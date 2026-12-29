<?php

namespace App\Http\Controllers;

use App\Models\CleanupJob;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\CleanupList;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The shared list, on the phone of everybody who cleans up.
 */
class SharedCleanupController extends Controller
{
    public function show(Request $request, Production $production, Event $event): Response
    {
        abort_unless(CleanupList::isShared($event), 404);

        return Inertia::render('productions/cleanup', [
            'event' => ['id' => $event->id, 'date' => $event->date, 'label' => $event->label()],
            'jobs' => CleanupList::forMember($event, $this->member($request, $production)),
        ]);
    }

    /**
     * Anyone ticks anything, and may take the tick away again.
     */
    public function done(Request $request, Production $production, CleanupJob $cleanupJob): RedirectResponse
    {
        abort_unless(CleanupList::isShared($cleanupJob->event), 404);
        $data = $request->validate(['is_done' => ['required', 'boolean']]);
        CleanupList::tick($cleanupJob, $this->member($request, $production), (bool) $data['is_done']);

        return back();
    }

    public function help(Request $request, Production $production, CleanupJob $cleanupJob): RedirectResponse
    {
        abort_unless(CleanupList::isShared($cleanupJob->event), 404);
        $data = $request->validate(['is_on' => ['required', 'boolean']]);
        CleanupList::help($cleanupJob, $this->member($request, $production), (bool) $data['is_on']);

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
