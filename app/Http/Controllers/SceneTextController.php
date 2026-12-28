<?php

namespace App\Http\Controllers;

use App\Actions\SaveSceneText;
use App\Enums\TechKind;
use App\Http\Requests\Script\SyncRequest;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\SetElement;
use App\Support\ChangeoverCalculator;
use App\Support\Roles;
use App\Support\RunningOrder;
use App\Support\SceneSummary;
use App\Support\SceneText;
use App\Support\Subjects;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SceneTextController extends Controller
{
    public function show(Request $request, Production $production, Scene $scene): Response
    {
        return Inertia::render('productions/scene', [
            'sceneId' => $scene->id,
            'runningOrder' => fn () => RunningOrder::toArray($production),
            'generations' => fn () => $production->generations()->get(['id', 'letter', 'label']),
            'text' => fn () => SceneText::since($scene, $production->memberFor($request->user()), 0),
            'speakers' => fn () => SceneText::speakers($production, $production->memberFor($request->user())),
            'roles' => fn () => Roles::forViews($production, $production->memberFor($request->user())),
            'revision' => fn () => $production->revisions()->value('number'),
            'changes' => fn () => (object) $scene->blocks()->whereNotNull('changed_in_revision')->pluck('changed_in_revision', 'uid')->all(),
            'subjects' => fn () => Subjects::of($production)->toArray(),
            'summary' => fn () => SceneSummary::of($scene)->toArray(),
            'start' => fn () => $this->start($production, $scene),
            // For the writers only: this is what they plan to tell.
            'plan' => fn () => $request->user()->can('seePlan', $production) ? $scene->only('summary') : null,
            'comments' => fn () => SceneText::comments($scene),
            'commentsVersion' => fn () => $scene->comments_version,
        ]);
    }

    /**
     * One request for everything the editor exchanges: it brings local changes
     * and the paragraph the cursor is in, and takes the changes of others.
     */
    public function sync(SyncRequest $request, Production $production, Scene $scene, SaveSceneText $save): JsonResponse
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $focus = $request->validated('focus');
        $refused = [];

        $canEdit = Gate::allows('editScript', $production);

        // Departments and players leave the words alone, and need no lock.
        abort_if(! $canEdit && $focus !== null, 403);

        if ($request->hasChanges()) {
            $refused = $save->handle(
                $scene,
                $member,
                $request->validated('client'),
                $request->rows('upserts'),
                $request->rows('places'),
                $request->rows('deletes'),
                $canEdit ? null : $member->annotationTypes(),
            );
        }

        $this->lock($scene, $member, $focus);

        $since = (int) $request->validated('since');
        $text = SceneText::since($scene, $member, $since, $refused);
        $isNew = $text['version'] !== $since;

        return response()->json([
            ...$text,
            'refused' => $refused,
            // Someone else's paragraph may have a speaker or prop this editor does not know yet.
            'speakers' => $text['blocks'] === [] ? null : SceneText::speakers($production, $member),
            'subjects' => $text['blocks'] === [] ? null : Subjects::of($production)->toArray(),
            'summary' => $isNew ? SceneSummary::of($scene)->toArray() : null,
            'comments_version' => (int) Scene::query()->whereKey($scene->id)->value('comments_version'),
        ]);
    }

    /**
     * How the scene starts: the scenery, the light and the music.
     *
     * @return array{set: list<array{element: string, state: string}>, light: string|null, music: string|null}
     */
    private function start(Production $production, Scene $scene): array
    {
        $states = ChangeoverCalculator::of($production)->statesIn($scene);
        $tech = $scene->techStates()->pluck('name', 'kind');

        return [
            'set' => array_values($production->setElements()->get()
                ->filter(fn (SetElement $element) => isset($states[$element->id]))
                ->map(fn (SetElement $element) => ['element' => $element->name, 'state' => $states[$element->id]['state']])
                ->all()),
            'light' => $tech->get(TechKind::Light->value),
            'music' => $tech->get(TechKind::Music->value),
        ];
    }

    /**
     * Takes the paragraph with the cursor and releases the previous one.
     */
    private function lock(Scene $scene, ProductionMember $member, ?string $focus): void
    {
        $mine = Block::query()->where('scene_id', $scene->id)->where('locked_by', $member->id)->get(['id', 'uid', 'locked_by', 'locked_at']);
        $release = $mine->reject(fn (Block $block) => $block->uid === $focus)->pluck('id');

        if ($release->isNotEmpty()) {
            Block::query()->whereIn('id', $release)->update(['locked_by' => null, 'locked_at' => null]);
        }

        $held = $mine->firstWhere('uid', $focus);

        // Renewing on every request would write all the time.
        if ($focus === null || $held?->locked_at?->isAfter(now()->subSeconds(5))) {
            return;
        }

        Block::query()
            ->where('scene_id', $scene->id)
            ->where('uid', $focus)
            ->where(fn ($query) => $query
                ->whereNull('locked_by')
                ->orWhere('locked_by', $member->id)
                ->orWhere('locked_at', '<=', now()->subSeconds(Block::LOCK_SECONDS)))
            ->update(['locked_by' => $member->id, 'locked_at' => now()]);
    }
}
