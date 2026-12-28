<?php

namespace App\Http\Controllers;

use App\Actions\PracticeCounter;
use App\Jobs\MakeVoiceClips;
use App\Models\PracticeSetting;
use App\Models\PracticeStat;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\TtsClip;
use App\Support\LineCast;
use App\Support\OfflineBundle;
use App\Support\PracticeScene;
use App\Support\PracticeScenes;
use App\Support\ShellFiles;
use App\Support\SoundFile;
use App\Support\TtsGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Learning a scene with the voices of the others.
 */
class PracticeController extends Controller
{
    /**
     * The scenes to practise, with what the director sees of it too.
     */
    public function index(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $revision = PracticeCounter::revision($member);
        $scenes = $this->scenes($member);
        $stats = PracticeStat::query()
            ->where('production_member_id', $member->id)
            ->where('since_revision', $revision)
            ->get()
            ->keyBy('scene_id');

        return Inertia::render('productions/practice/index', [
            'revision' => $revision ?: null,
            'scenes' => $scenes->map(fn (Scene $scene) => [
                ...$scene->only('id', 'number', 'title'),
                'count' => $stats->get($scene->id)->count ?? 0,
                'last_on' => $stats->get($scene->id)?->last_practiced_on,
            ]),
        ]);
    }

    public function show(Request $request, Production $production, Scene $scene, TtsGenerator $generator): Response
    {
        $member = $this->member($request, $production);
        $scene->setRelation('production', $production);
        $practice = new PracticeScene($scene, $member, new LineCast($production));
        $isComplete = $generator->missing($scene) === [];

        // Not again while the page only asks how far it is.
        if (! $isComplete && ! $request->hasHeader('X-Inertia-Partial-Data')) {
            MakeVoiceClips::forScenes($scene->id);
        }

        return Inertia::render('productions/practice/scene', [
            'scene' => $scene->only('id', 'number', 'title'),
            'memberId' => $member->id,
            'revision' => PracticeCounter::revision($member) ?: null,
            'roles' => $practice->roles(),
            'cards' => fn () => $practice->cards(),
            'speech' => fn () => ['clips' => (object) $practice->clips(), 'is_complete' => $isComplete],
            'settings' => PracticeSetting::of($request->user())->only('read_directions', 'play_music', 'auto_advance', 'tempo'),
        ]);
    }

    /**
     * What is on this device only the device knows; this is what there is.
     */
    public function offline(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $cast = new LineCast($production);

        return Inertia::render('productions/practice/offline', [
            'revision' => PracticeCounter::revision($member) ?: null,
            'scenes' => $this->scenes($member)->map(fn (Scene $scene) => (new OfflineBundle($production, $scene, $member, $cast))->summary()),
            'files' => ShellFiles::all(),
        ]);
    }

    /** All that a device has to keep of a scene. */
    public function bundle(Request $request, Production $production, Scene $scene, TtsGenerator $generator): JsonResponse
    {
        $member = $this->member($request, $production);
        $bundle = new OfflineBundle($production, $scene, $member, new LineCast($production));

        // What is said later makes it a newer version.
        if ($generator->missing($scene) !== []) {
            MakeVoiceClips::forScenes($scene->id);
        }

        return response()->json([
            ...$bundle->summary(),
            'files' => $bundle->files,
            'url' => route('productions.practice.scene', [$production, $scene], false),
            'props' => [
                'scene' => $scene->only('id', 'number', 'title'),
                'memberId' => $member->id,
                'revision' => $bundle->revision(),
                'roles' => $bundle->roles,
                'cards' => $bundle->cards,
                // Without a connection there is nothing to wait for.
                'speech' => ['clips' => (object) $bundle->clips, 'is_complete' => true],
                'settings' => PracticeSetting::of($request->user())->only('read_directions', 'play_music', 'auto_advance', 'tempo'),
            ],
        ]);
    }

    /**
     * The production is only for the policy: the settings go along everywhere.
     */
    public function settings(Request $request, Production $production): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'read_directions' => ['required', 'boolean'],
            'play_music' => ['required', 'boolean'],
            'auto_advance' => ['required', 'boolean'],
            'tempo' => ['required', 'numeric', Rule::in(PracticeSetting::TEMPOS)],
        ]);
        PracticeSetting::of($request->user())->fill($data)->save();

        // Chosen without a connection and sent later.
        return $request->wantsJson() ? response()->json($data) : back();
    }

    public function finish(Request $request, Production $production, Scene $scene, PracticeCounter $counter): JsonResponse
    {
        // Without a connection a device keeps the number and the day.
        $request->validate([
            'times' => ['integer', 'between:1,100'],
            'on' => ['date_format:Y-m-d'],
            'revision' => ['nullable', 'integer'],
        ]);
        $member = $this->member($request, $production);

        // That was the text of before.
        if ($request->has('revision') && $request->integer('revision') !== PracticeCounter::revision($member)) {
            return response()->json(['count' => 0]);
        }

        $stat = $counter->handle($member, $scene, $request->integer('times', 1), $request->string('on')->value() ?: null);

        return response()->json(['count' => $stat->count]);
    }

    public function clip(Production $production, TtsClip $clip): BinaryFileResponse
    {
        abort_unless($clip->block->scene->production_id === $production->id, 404);

        return SoundFile::response($clip->path);
    }

    /**
     * Where this member speaks; every scene for a director without a part.
     *
     * @return Collection<int, Scene>
     */
    private function scenes(ProductionMember $member): Collection
    {
        $scenes = new PracticeScenes($member->production);

        return $member->castings()->doesntExist() ? $scenes->all : $scenes->of($member->id);
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());

        return $member->setRelation('production', $production);
    }
}
