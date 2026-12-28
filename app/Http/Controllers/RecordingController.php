<?php

namespace App\Http\Controllers;

use App\Actions\SaveRecording;
use App\Enums\RecordingGroup;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Scene;
use App\Support\BlockContent;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;
use App\Support\SoundFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Players record their own lines.
 */
class RecordingController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $todo = RecordingTodo::of($member);
        $lines = collect($todo->lines());

        return Inertia::render('productions/recording/index', [
            'roles' => $lines->map(fn (RecordingLine $line) => $line->role())->unique()->values(),
            'counts' => $todo->counts(),
            'minutes' => $todo->minutes(),
            'hasRecordings' => $member->recordings()->exists(),
            'scenes' => $todo->scenes()->map(fn (Scene $scene) => [
                ...$scene->only('id', 'number', 'title'),
                'counts' => $todo->counts($scene),
                'notes' => collect($todo->lines($scene))
                    ->filter(fn (RecordingLine $line) => $line->group === RecordingGroup::Rejected)
                    ->map(fn (RecordingLine $line) => $line->recording?->director_note)
                    ->filter()
                    ->unique()
                    ->values(),
            ]),
        ]);
    }

    public function show(Request $request, Production $production, Scene $scene): Response|RedirectResponse
    {
        $member = $this->member($request, $production);
        if ($production->closed_at !== null) {
            return to_route('productions.recording.index', $production);
        }

        $lines = RecordingTodo::of($member, $scene)->lines($scene);
        abort_if($lines === [], 404);

        return Inertia::render('productions/recording/scene', [
            'scene' => $scene->only('id', 'number', 'title'),
            'hasConsent' => $member->recording_consent_at !== null,
            'lines' => array_map(fn (RecordingLine $line) => [
                'id' => $line->block->id,
                'role' => $line->role(),
                'text' => BlockContent::parts($line->block->content),
                'hash' => RecordingLine::hash($line->text),
                'cue' => $line->cue,
                'group' => $line->group->value,
                'changed_in' => $line->block->changed_in_revision,
                'recording' => $line->recording?->toLine(),
            ], $lines),
        ]);
    }

    public function consent(Request $request, Production $production): RedirectResponse
    {
        $member = $this->member($request, $production);
        $member->forceFill(['recording_consent_at' => $member->recording_consent_at ?? now()])->save();

        return back();
    }

    public function store(Request $request, Production $production, Scene $scene, Block $block, SaveRecording $save): RedirectResponse
    {
        $member = $this->member($request, $production);
        abort_if($member->recording_consent_at === null || $production->closed_at !== null, 403);

        $line = RecordingTodo::of($member, $scene)->line($block);
        abort_if($line === null, 403);

        $data = $request->validate([
            'hash' => ['required', 'string'],
            // Browsers record sound in a container that also holds video.
            'audio' => ['required', 'file', 'max:8192', 'mimetypes:audio/webm,video/webm,audio/mp4,video/mp4,audio/x-m4a,audio/ogg,video/ogg,application/ogg'],
        ]);

        if ($data['hash'] !== RecordingLine::hash($line->text)) {
            throw ValidationException::withMessages(['hash' => __('messages.line_changed')]);
        }

        $save->handle($member, $line, $data['audio']);

        return back();
    }

    public function audio(Production $production, Recording $recording): BinaryFileResponse
    {
        Gate::authorize('listen', $recording);

        return SoundFile::response($recording->path);
    }

    public function destroy(Production $production, Recording $recording): RedirectResponse
    {
        Gate::authorize('delete', $recording);
        $recording->delete();

        return back();
    }

    public function destroyAll(Request $request, Production $production): RedirectResponse
    {
        $this->member($request, $production)->deleteRecordings();

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());

        return $member->setRelation('production', $production);
    }
}
