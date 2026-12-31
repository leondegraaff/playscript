<?php

namespace App\Http\Controllers;

use App\Enums\AnnotationType;
use App\Enums\ApplicationStatus;
use App\Enums\BlockType;
use App\Enums\MemberRole;
use App\Enums\SceneStatus;
use App\Http\Requests\Productions\StoreProductionRequest;
use App\Models\Annotation;
use App\Models\Application;
use App\Models\Block;
use App\Models\Comment;
use App\Models\Inventory;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Revision;
use App\Models\Scene;
use App\Support\ActorScript;
use App\Support\CharacterDossier;
use App\Support\CleanupList;
use App\Support\DepartmentOverview;
use App\Support\InventoryTransport;
use App\Support\LineCast;
use App\Support\Roles;
use App\Support\RunningOrder;
use App\Support\ScriptTab;
use App\Support\ScriptText;
use App\Support\SpeakerNames;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ProductionController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('productions/index', [
            // Asked for, and not in yet.
            'applications' => $request->user()->applications()
                ->where('status', ApplicationStatus::Open)
                ->with('production')
                ->orderBy('id')
                ->get()
                ->map(fn (Application $application) => ['id' => $application->id, ...$application->production->only('name', 'title')]),
            // A manager may have no production at the moment.
            'inventories' => Inventory::for($request->user())->filter(fn (Inventory $inventory) => $inventory->isManagedBy($request->user()))->values()->map->only('id', 'name'),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('productions/create', [
            'inventories' => Inventory::for($request->user())->map->only('id', 'name'),
        ]);
    }

    /**
     * Whoever creates a production becomes its first admin.
     */
    public function store(StoreProductionRequest $request): RedirectResponse
    {
        $production = DB::transaction(function () use ($request): Production {
            $production = new Production($request->safe()->except('inventory_id'));
            $production->forceFill(['inventory_id' => $request->inventoryId()])->save();

            $member = new ProductionMember(['display_name' => $request->user()->name]);
            $member->user()->associate($request->user());
            $production->members()->save($member);
            $member->setRoles([MemberRole::Admin]);

            return $production;
        });

        return to_route('productions.show', $production);
    }

    public function show(Production $production): Response
    {
        $member = $production->memberFor(request()->user()) ?? abort(404);
        $canManageMembers = request()->user()->can('manageMembers', $production);
        $canClose = request()->user()->can('close', $production);
        $scenes = Scene::inOrder($production)->keyBy('id');
        $place = fn (int $sceneId) => $scenes[$sceneId]->only('id', 'number', 'title');

        $revision = $production->revisions()->first();

        return Inertia::render('productions/show', [
            'cleanup' => CleanupList::today($production, $member),
            'roles' => (new CharacterDossier($production, $member))->own(),
            'scenes' => $production->scenes()->pluck('status')->countBy(fn (SceneStatus $status) => $status->value),
            'planned' => request()->user()->can('seePlan', $production)
                ? $production->planScenes()->where('status', SceneStatus::Planned)->count()
                : 0,
            'questions' => $this->questions($scenes, $place),
            'unknown' => Block::query()
                ->whereRelation('scene', 'production_id', $production->id)
                ->where('type', BlockType::Dialogue)
                ->whereNull('character_id')
                ->whereNotNull('speaker')
                ->get(['speaker', 'scene_id'])
                ->unique(fn (Block $block) => SpeakerNames::key((string) $block->speaker))
                ->map(fn (Block $block) => ['text' => $block->speaker, 'scene' => $place($block->scene_id)])
                ->values(),
            'openLines' => request()->user()->can('editScript', $production) ? $this->openLines($production, $scenes) : [],
            'comments' => Comment::query()
                ->whereIn('scene_id', $scenes->keys())
                ->whereNull('parent_id')
                ->whereNull('mark_id')
                ->whereNull('resolved_at')
                ->orderBy('id')
                ->get()
                ->map(fn (Comment $comment) => ['text' => $comment->body, 'department' => $comment->department?->value, 'scene' => $place($comment->scene_id)]),
            'revision' => $revision?->only('number', 'summary'),
            'changed' => $this->changedLines($production, $revision),
            'inventoryOut' => $canClose ? InventoryTransport::outstanding($production) : 0,
            'departments' => fn () => $this->departments($production),
            'members' => $canManageMembers ? [
                'total' => $production->members()->count(),
                'invited' => $production->members()->whereNotNull('invite_token')->count(),
                'applied' => $production->applications()->where('status', ApplicationStatus::Open)->count(),
            ] : null,
        ]);
    }

    /**
     * The open questions: those with a conversation, and marks nobody wrote at yet.
     *
     * @param  Collection<int, Scene>  $scenes
     * @param  Closure(int): array<string, mixed>  $place
     * @return list<array{text: string, department: string|null, scene: array<string, mixed>}>
     */
    private function questions(Collection $scenes, Closure $place): array
    {
        $threads = Comment::query()
            ->whereIn('scene_id', $scenes->keys())
            ->whereNull('parent_id')
            ->whereNotNull('mark_id')
            ->orderBy('id')
            ->get();

        $written = $threads->whereNull('resolved_at')->map(fn (Comment $comment) => [
            'text' => implode(': ', array_filter([Str::limit((string) $comment->quote, 60), $comment->body])),
            'department' => $comment->department?->value,
            'scene' => $place($comment->scene_id),
        ]);

        $marks = Annotation::query()
            ->where('type', AnnotationType::Question)
            ->whereHas('block', fn ($query) => $query->whereIn('scene_id', $scenes->keys()))
            ->with('block:id,scene_id')
            ->orderBy('id')
            ->get()
            ->unique('mark_id')
            ->whereNotIn('mark_id', $threads->pluck('mark_id'))
            ->map(fn (Annotation $question) => ['text' => $question->text, 'department' => null, 'scene' => $place($question->block->scene_id)]);

        return [...$written->values()->all(), ...$marks->values()->all()];
    }

    /**
     * @return array{bars: list<array{department: string, done: int, total: int}>, attention: int}
     */
    private function departments(Production $production): array
    {
        $overview = new DepartmentOverview($production, $production->memberFor(request()->user()) ?? abort(404));

        return ['bars' => $overview->bars(), 'attention' => $overview->attentionCount()];
    }

    /**
     * Lines that two players could say: nobody can record those.
     *
     * @param  Collection<int, Scene>  $scenes
     * @return list<array{text: string, scene: array<string, mixed>}>
     */
    private function openLines(Production $production, Collection $scenes): array
    {
        $cast = new LineCast($production);

        return array_values(Block::query()
            ->whereIn('scene_id', $scenes->keys())
            ->where('type', BlockType::Dialogue)
            ->whereNotNull('character_id')
            ->whereNull('generation_id')
            ->with('character')
            ->orderBy('position')
            ->get()
            ->filter(fn (Block $block) => $cast->isOpen($block, $scenes[$block->scene_id]))
            ->sortBy(fn (Block $block) => $scenes->keys()->search($block->scene_id))
            ->map(fn (Block $block) => [
                'text' => "{$block->character?->name}: {$block->plain_text}",
                'scene' => $scenes[$block->scene_id]->only('id', 'number', 'title'),
            ])
            ->all());
    }

    /**
     * What a player has to learn again since the last revision.
     *
     * @return list<array{text: string, scene: array{id: int, number: string, title: string}}>
     */
    private function changedLines(Production $production, ?Revision $revision): array
    {
        $member = $production->memberFor(request()->user());
        $roles = Roles::of($production)->filter(fn (array $role) => in_array($member?->id, $role['member_ids'], true));

        if ($revision === null || $roles->isEmpty()) {
            return [];
        }

        $script = new ActorScript(ScriptText::current($production), array_values($roles->all()));

        return array_map(fn (array $changed) => [
            'text' => $changed['line']->text,
            'scene' => ['id' => $changed['scene']->id, 'number' => $changed['scene']->number, 'title' => $changed['scene']->title],
        ], $script->changedIn($revision->number));
    }

    public function script(Request $request, Production $production): Response
    {
        ScriptTab::Script->remember($request, $production);

        return Inertia::render('productions/script', [
            'runningOrder' => RunningOrder::toArray($production),
            'generations' => $production->generations()->get(['id', 'letter', 'label']),
        ]);
    }

    /**
     * Where the menu leads.
     */
    public function openScript(Request $request, Production $production): RedirectResponse
    {
        $tab = $request->user()->can('seePlan', $production) ? ScriptTab::last($request, $production) : ScriptTab::Script;

        return to_route("productions.{$tab->value}", $production);
    }
}
