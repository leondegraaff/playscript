<?php

namespace App\Http\Controllers;

use App\Enums\PrintDocument;
use App\Models\Character;
use App\Models\Comment;
use App\Models\Cue;
use App\Models\Event;
use App\Models\Production;
use App\Models\Scene;
use App\Models\SetElement;
use App\Models\TechState;
use App\Support\ActorScript;
use App\Support\ChangeoverCalculator;
use App\Support\CharacterDossier;
use App\Support\CleanupList;
use App\Support\CostumeChangeCalculator;
use App\Support\CuePlaces;
use App\Support\CueSheet;
use App\Support\FullScript;
use App\Support\InventoryTransport;
use App\Support\InventoryView;
use App\Support\LookBook;
use App\Support\MakeupPlanner;
use App\Support\MakeupTimes;
use App\Support\Paper;
use App\Support\Photos;
use App\Support\Roles;
use App\Support\ScenePlan;
use App\Support\SceneSummary;
use App\Support\ScriptScene;
use App\Support\ScriptText;
use App\Support\ShowDays;
use App\Support\Subjects;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The papers that come out of the script. The pdf is made from the same page
 * as the one on screen.
 *
 * @phpstan-import-type Changeover from ChangeoverCalculator
 */
class PrintController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $production->memberFor($request->user()) ?? abort(404);

        return Inertia::render('productions/print', [
            'scenes' => Scene::inOrder($production)->map(fn (Scene $scene) => $scene->only('id', 'number', 'title')),
            'revisions' => $production->revisions()->pluck('number'),
            'roles' => Roles::forViews($production, $member),
            // A player prints the own looks; there is nothing to choose.
            'players' => $member->canSeeLooks()
                ? $production->members()->whereHas('castings')->orderBy('display_name')->get()->map->only('id', 'display_name')
                : [],
            'days' => ShowDays::options(ShowDays::withMakeup($production, $member)),
            // As they are on paper: without who is only in the plan.
            'characters' => array_values((new CharacterDossier($production, $member, asPlayer: true))->characters()->map(fn (Character $character) => $character->only('id', 'name'))->all()),
            'has_plan' => $request->user()->can('seePlan', $production),
        ]);
    }

    public function show(Request $request, Production $production, PrintDocument $document): HttpResponse
    {
        return response($this->render($request, $production, $document, isPdf: false));
    }

    public function pdf(Request $request, Production $production, PrintDocument $document): HttpResponse
    {
        $html = $this->render($request, $production, $document, isPdf: true);

        return Paper::download($html, "{$production->name} ".__("print.document.{$document->value}"));
    }

    private function render(Request $request, Production $production, PrintDocument $document, bool $isPdf): string
    {
        $options = $request->validate([
            'scene' => ['nullable', 'integer'],
            'revision' => ['nullable', 'integer', Rule::exists('revisions', 'number')->where('production_id', $production->id)],
            'role' => ['nullable', 'string', 'max:50'],
            'whole' => ['nullable', 'boolean'],
            'player' => ['nullable', 'integer'],
            'event' => ['nullable', 'integer'],
            'character' => ['nullable', 'integer'],
            'hidden' => ['nullable', 'boolean'],
        ]);
        $sceneId = isset($options['scene']) ? (int) $options['scene'] : null;

        $data = match ($document) {
            PrintDocument::Full => $this->full($production, $sceneId),
            PrintDocument::Script => $this->script($request, $production, $options, $sceneId),
            PrintDocument::Tech => $this->tech($production, $sceneId),
            PrintDocument::Props, PrintDocument::PropsCompact => $this->props($production, $sceneId),
            PrintDocument::Changeovers => $this->changeovers($production, $sceneId),
            PrintDocument::Cues => $this->cues($production, $sceneId),
            PrintDocument::CostumeChanges => $this->costumeChanges($request, $production),
            PrintDocument::Makeup => $this->makeup($request, $production, isset($options['event']) ? (int) $options['event'] : null),
            PrintDocument::Cleanup => $this->cleanup($request, $production, isset($options['event']) ? (int) $options['event'] : null),
            PrintDocument::InventoryCollect, PrintDocument::InventoryReturn => $this->transport($request, $production, $document === PrintDocument::InventoryReturn),
            PrintDocument::ScenePlan => $this->scenePlan($request, $production),
            PrintDocument::Dossier => $this->dossier($request, $production, isset($options['character']) ? (int) $options['character'] : null, (bool) ($options['hidden'] ?? false)),
            PrintDocument::Lookbook, PrintDocument::Wardrobe => $this->looks($request, $production, isset($options['player']) ? (int) $options['player'] : null),
        };

        return view("print.{$document->value}", [
            ...$data,
            'production' => $production,
            'version' => Paper::version($production, $data['revision'] ?? null),
            'title' => __("print.document.{$document->value}"),
            'backUrl' => $data['backUrl'] ?? route('productions.print.index', $production),
            'styles' => Paper::styles(),
            'pdfUrl' => $isPdf ? null : route('productions.print.pdf', [$production, $document, ...array_filter($options, fn (mixed $value) => $value !== null)]),
        ])->render();
    }

    /**
     * @return array<string, mixed>
     */
    private function cleanup(Request $request, Production $production, ?int $eventId): array
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $event = CleanupList::pick(ShowDays::of($production)->filter(fn (Event $event) => CleanupList::isSeenBy($event, $member)), $eventId) ?? abort(404);

        return [
            'event' => $event,
            'jobs' => $event->cleanupJobs()->with('members')->get(),
            'backUrl' => $member->canPlan() ? route('productions.cleanup.index', [$production, 'event' => $event->id]) : route('productions.cleanup.show', [$production, $event]),
        ];
    }

    /**
     * What still has to be fetched or brought back, one place on a page.
     *
     * @return array<string, mixed>
     */
    private function transport(Request $request, Production $production, bool $isReturn): array
    {
        abort_unless($request->user()->can('useInventory', $production), 404);
        $stops = $isReturn ? InventoryTransport::return($production) : InventoryTransport::collect($production);

        return [
            'stops' => array_values(array_filter(array_map(fn (array $stop) => [
                ...$stop,
                'lines' => array_values(array_filter($stop['lines'], fn (array $line) => ! $line['is_done'])),
            ], $stops), fn (array $stop) => $stop['lines'] !== [])),
            'photos' => InventoryTransport::photos($production),
            'backUrl' => route('productions.inventory.transport', $production),
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    private function script(Request $request, Production $production, array $options, ?int $sceneId): array
    {
        $member = $production->memberFor($request->user());
        $all = Roles::for($production, $member);
        $key = $options['role'] ?? null;

        $roles = $key === 'mine'
            ? $all->filter(fn (array $role) => in_array($member?->id, $role['member_ids'], true))
            : $all->only($key === null ? [] : [$key]);

        abort_if($key !== null && $roles->isEmpty(), 404);

        $revision = isset($options['revision'])
            ? $production->revisions()->where('number', $options['revision'])->sole()
            : null;
        $text = $revision === null ? ScriptText::current($production, $sceneId) : ScriptText::ofRevision($revision, $sceneId);
        $script = new ActorScript($text, array_values($roles->all()));
        $isWhole = $sceneId !== null || $roles->isEmpty() || (bool) ($options['whole'] ?? false);

        return [
            'revision' => $revision,
            'number' => $revision->number ?? $production->revisions()->value('number'),
            'script' => $script,
            'closed' => Comment::closedQuestions($production),
            'scenes' => $isWhole ? $text->scenes : $script->scenes(),
            'name' => $script->title() ?: $production->title ?? $production->name,
            'player' => $key === 'mine' ? $member?->display_name : $roles->first()['player'] ?? null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function full(Production $production, ?int $sceneId): array
    {
        $calculator = ChangeoverCalculator::of($production);

        return [
            'scenes' => FullScript::scenes($production, $sceneId, $calculator),
            'start' => $this->start($production),
            'changeovers' => $this->byScene($calculator),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tech(Production $production, ?int $sceneId): array
    {
        $subjects = Subjects::of($production);

        return [
            'scenes' => array_map(fn (ScriptScene $scene) => [
                'scene' => $scene,
                'rows' => CueSheet::rows($scene, $subjects),
            ], ScriptText::current($production, $sceneId)->scenes),
            'start' => $this->start($production),
            'changeovers' => $this->byScene(ChangeoverCalculator::of($production)),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function props(Production $production, ?int $sceneId): array
    {
        $subjects = Subjects::of($production);
        $roles = Roles::of($production);
        $models = Scene::inOrder($production)->keyBy('id');
        $scenes = [];

        foreach (ScriptText::current($production)->scenes as $index => $scene) {
            $props = SceneSummary::of($models[$scene->id], $subjects)->props();

            if ($props !== []) {
                $scenes[] = [
                    'scene' => $scene,
                    'index' => $index + 1,
                    'props' => array_map(fn (array $prop) => [
                        'name' => $prop['name'],
                        'prop' => $subjects->props->get($prop['id']),
                        'used_by' => Roles::names($prop['used_by'], $scene, $roles, $subjects),
                    ], $props),
                ];
            }
        }

        foreach ($scenes as $index => $scene) {
            $scenes[$index]['next'] = $scenes[$index + 1] ?? null;
        }

        return [
            'scenes' => array_values(array_filter($scenes, fn (array $row) => $sceneId === null || $row['scene']->id === $sceneId)),
            'total' => $models->count(),
            'photos' => InventoryView::photoPaths($production, 'prop'),
        ];
    }

    /**
     * Light and sound in the order of the script.
     *
     * @return array<string, mixed>
     */
    private function cues(Production $production, ?int $sceneId): array
    {
        $places = CuePlaces::of($production);
        $cues = $places->sorted($production->cues()->whereNull('orphaned_at')->with('scene')->get())
            ->filter(fn (Cue $cue) => $sceneId === null || $cue->scene_id === $sceneId);

        return [
            'count' => $cues->count(),
            'scenes' => $cues->groupBy('scene_id')->map(fn (Collection $cues) => [
                'scene' => $cues[0]->scene,
                'cues' => $cues->map(fn (Cue $cue) => ['cue' => $cue, 'moment' => $places->momentOf($cue)]),
            ]),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function changeovers(Production $production, ?int $sceneId): array
    {
        $all = collect(ChangeoverCalculator::of($production)->changeovers());
        $photos = InventoryView::photoPaths($production, 'set_element');

        return [
            'changeovers' => $all->filter(fn (array $changeover) => $sceneId === null || $changeover['from']->id === $sceneId),
            'total' => $all->count(),
            'start' => $this->start($production),
            'photo' => fn (Scene|SetElement $of) => Photos::dataUri($of instanceof Scene ? $of->set_photo_path : $of->photo_path ?? $photos[$of->id] ?? null),
            'elements' => $production->setElements()->with('owner')->get()->keyBy('id'),
        ];
    }

    /**
     * The whole evening, with what is not written yet.
     *
     * @return array<string, mixed>
     */
    private function scenePlan(Request $request, Production $production): array
    {
        abort_unless($request->user()->can('seePlan', $production), 404);
        $plan = new ScenePlan($production);

        return [
            'rows' => $plan->rows(),
            'duration' => $plan->duration(),
            'characters' => $plan->characters->keyBy('id'),
            'minutes' => fn (int $seconds) => __('print.minutes', ['count' => max(1, (int) round($seconds / 60))]),
        ];
    }

    /**
     * Without what is hidden, also for whoever writes: that paper goes to the
     * players. Only on request, and then it says so on every page.
     *
     * @return array<string, mixed>
     */
    private function dossier(Request $request, Production $production, ?int $characterId, bool $withHidden): array
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $withHidden = $withHidden && $member->canEditScript();
        $dossiers = (new CharacterDossier($production, $member, asPlayer: ! $withHidden))->papers($characterId);
        abort_if($characterId !== null && $dossiers === [], 404);

        return [
            'dossiers' => $dossiers,
            'withHidden' => $withHidden,
            'minutes' => fn (int $seconds) => __('print.minutes', ['count' => max(1, (int) round($seconds / 60))]),
            ...($characterId === null ? [] : ['backUrl' => route('productions.characters.show', [$production, $characterId])]),
        ];
    }

    /**
     * What everyone wears; a player prints only what is their own.
     *
     * @return array<string, mixed>
     */
    private function looks(Request $request, Production $production, ?int $playerId): array
    {
        $book = new LookBook($production, $production->memberFor($request->user()) ?? abort(404));

        return [
            'book' => $book,
            'players' => $book->byPlayer($playerId),
            'looks' => $book->looks($playerId),
            'changes' => collect((new CostumeChangeCalculator($production, $book->appearances))->changes)->groupBy('member_id'),
        ];
    }

    /**
     * In the order of the evening; a player prints only the own ones.
     *
     * @return array<string, mixed>
     */
    private function costumeChanges(Request $request, Production $production): array
    {
        $member = $production->memberFor($request->user()) ?? abort(404);

        return ['changes' => array_values(array_filter(
            (new CostumeChangeCalculator($production))->changes,
            fn (array $change) => $member->canSeeLooks() || $change['member_id'] === $member->id,
        ))];
    }

    /**
     * The order in the make-up room, by chair.
     *
     * @return array<string, mixed>
     */
    private function makeup(Request $request, Production $production, ?int $eventId): array
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $event = ShowDays::pick(ShowDays::withMakeup($production, $member), $eventId);

        if ($event === null) {
            return ['event' => null, 'chairs' => []];
        }

        $planner = new MakeupPlanner($production, $event);
        $rows = collect((new MakeupTimes($production, $planner))->rows)->groupBy('chair');

        return [
            'event' => $event,
            'chairs' => array_map(fn (int $chair) => $rows->get($chair, collect()), array_combine($all = range(1, $planner->plan->chairs), $all)),
        ];
    }

    /**
     * The changeover after each scene.
     *
     * @return Collection<int, Changeover>
     */
    private function byScene(ChangeoverCalculator $calculator): Collection
    {
        return collect($calculator->changeovers())->keyBy(fn (array $changeover) => $changeover['from']->id);
    }

    /**
     * Light and music at the start, by scene.
     *
     * @return Collection<int, Collection<string, string>>
     */
    private function start(Production $production): Collection
    {
        return $production->scenes()->with('techStates')->get()->mapWithKeys(fn (Scene $scene) => [
            $scene->id => $scene->techStates->mapWithKeys(fn (TechState $state) => [$state->kind->value => $state->name]),
        ]);
    }
}
