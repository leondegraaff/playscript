<?php

namespace App\Http\Controllers;

use App\Actions\RecordRevision;
use App\Jobs\MakeVoiceClips;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Revision;
use App\Notifications\RecordAgain;
use App\Notifications\ScriptUpdated;
use App\Support\ScriptComparison;
use App\Support\ScriptLine;
use App\Support\ScriptText;
use App\Support\StaleMarker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RevisionController extends Controller
{
    public function index(Production $production): Response
    {
        return Inertia::render('productions/revisions', [
            'revisions' => $production->revisions()->get(['number', 'summary', 'author', 'created_at'])->map(fn (Revision $revision) => [
                ...$revision->only('number', 'summary', 'author'),
                'created_at' => $revision->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function store(Request $request, Production $production, RecordRevision $record): RedirectResponse
    {
        $data = $request->validate(['summary' => ['required', 'string', 'max:255']]);
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());

        $revision = $record->handle($production, $member, $data['summary']);
        $this->announce($production, $revision, $member);
        MakeVoiceClips::forScenes(...$production->scenes()->pluck('id')->all());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.revision_recorded', ['number' => $revision->number])]);

        return back();
    }

    /**
     * One message per person and channel: who has to record lines again hears
     * of the revision that way.
     */
    private function announce(Production $production, Revision $revision, ProductionMember $author): void
    {
        $again = StaleMarker::players($revision)->keyBy('id');

        foreach ($production->members()->with('user')->whereKeyNot($author->id)->get() as $reader) {
            $told = [];

            if ($again->has($reader->id) && $reader->user !== null) {
                $notice = new RecordAgain($reader, $revision);
                $told = $notice->text() === null ? [] : $notice->via($reader->user);
                $notice->send();
            }

            (new ScriptUpdated($reader, $revision, $told))->send();
        }
    }

    /**
     * Two revisions side by side, or a revision and the script of now.
     */
    public function compare(Request $request, Production $production): Response
    {
        $numbers = $production->revisions()->pluck('number');
        abort_if($numbers->isEmpty(), 404);

        $options = $request->validate([
            'from' => ['nullable', Rule::in($numbers)],
            'to' => ['nullable', Rule::in($numbers)],
            'scene' => ['nullable', 'integer'],
        ]);
        $to = isset($options['to']) ? (int) $options['to'] : null;
        $from = isset($options['from']) ? (int) $options['from'] : (int) ($numbers->first(fn (int $number) => $to === null || $number < $to) ?? $numbers->last());

        $scenes = ScriptComparison::between($this->script($production, $from), $this->script($production, $to));
        $current = collect($scenes)->first(fn (array $each) => $each['scene']->id === (int) ($options['scene'] ?? 0))
            ?? collect($scenes)->first(fn (array $each) => $each['changes'] > 0)
            ?? $scenes[0] ?? null;

        $line = fn (?ScriptLine $line) => $line === null ? null : ['type' => $line->type->value, 'speaker' => $line->speaker, 'text' => $line->text];

        return Inertia::render('productions/compare', [
            'numbers' => $numbers,
            'from' => $from,
            'to' => $to,
            'sceneId' => $current === null ? null : $current['scene']->id,
            'scenes' => array_map(fn (array $each) => [
                'id' => $each['scene']->id,
                'number' => $each['scene']->number,
                'title' => $each['scene']->title,
                'changes' => $each['changes'],
            ], $scenes),
            'rows' => array_map(fn (array $row) => ['kind' => $row['kind'], 'was' => $line($row['was']), 'now' => $line($row['now'])], $current['rows'] ?? []),
        ]);
    }

    private function script(Production $production, ?int $number): ScriptText
    {
        return $number === null
            ? ScriptText::current($production)
            : ScriptText::ofRevision($production->revisions()->where('number', $number)->sole());
    }
}
