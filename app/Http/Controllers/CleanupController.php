<?php

namespace App\Http\Controllers;

use App\Actions\ShareCleanup;
use App\Enums\CleanupAudience;
use App\Models\CleanupJob;
use App\Models\Event;
use App\Models\Production;
use App\Support\CleanupList;
use App\Support\ShowDays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Making and dividing the list of what has to be cleaned up.
 */
class CleanupController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $days = ShowDays::of($production);
        $event = CleanupList::pick($days, $request->integer('event') ?: null);

        return Inertia::render('productions/departments/cleanup', [
            'days' => ShowDays::options($days),
            'event' => $event?->id,
            'is_shared' => $event !== null && CleanupList::isShared($event),
            'jobs' => $event === null ? [] : CleanupList::jobs($event),
            // To pick from; any other place can be typed.
            'places' => $production->memberFor($request->user())?->canUseInventory($production)
                ? $production->inventory?->places()->pluck('name') ?? []
                : [],
            'people' => $event === null ? [] : CleanupList::people($event),
            'sources' => CleanupList::sources($request->user(), $production, $event)->map(fn (Event $source) => [
                'id' => $source->id,
                'production' => $source->production_id === $production->id ? null : $source->production->name,
                'date' => $source->date,
                'count' => (int) $source->getAttribute('cleanup_jobs_count'),
            ]),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        CleanupList::add($this->event($request, $production), $request->validate($this->rules()));

        return back();
    }

    public function update(Request $request, Production $production, CleanupJob $cleanupJob): RedirectResponse
    {
        $data = $request->validate($this->rules('sometimes'));
        DB::transaction(function () use ($cleanupJob, $data): void {
            $cleanupJob->update($data);

            if ($cleanupJob->audience !== CleanupAudience::Members) {
                $cleanupJob->members()->detach();
            }
        });

        return back();
    }

    public function destroy(Production $production, CleanupJob $cleanupJob): RedirectResponse
    {
        $cleanupJob->delete();

        return back();
    }

    public function assign(Request $request, Production $production, CleanupJob $cleanupJob, int $member): RedirectResponse
    {
        $data = $request->validate(['is_on' => ['required', 'boolean']]);
        CleanupList::assign($cleanupJob, $production->members()->findOrFail($member), (bool) $data['is_on']);

        return back();
    }

    public function order(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate(['jobs' => ['present', 'array'], 'jobs.*' => ['integer', 'distinct']]);
        CleanupList::arrange($this->event($request, $production), array_values(array_map(intval(...), $data['jobs'])));

        return back();
    }

    public function takeOver(Request $request, Production $production): RedirectResponse
    {
        $event = $this->event($request, $production);
        $source = CleanupList::sources($request->user(), $production, $event)->find($request->integer('source')) ?? abort(404);
        CleanupList::takeOver($source, $event);

        return back();
    }

    public function share(Request $request, Production $production, ShareCleanup $share): RedirectResponse
    {
        $share->handle($this->event($request, $production), $request->user());

        return back();
    }

    private function event(Request $request, Production $production): Event
    {
        return ShowDays::of($production)->find($request->integer('event_id')) ?? abort(404);
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(string $presence = 'required'): array
    {
        return [
            'title' => [$presence, 'required', 'string', 'max:100'],
            'destination' => ['nullable', 'string', 'max:100'],
            'extra' => ['nullable', 'string', 'max:500'],
            'audience' => [Rule::enum(CleanupAudience::class)],
        ];
    }
}
