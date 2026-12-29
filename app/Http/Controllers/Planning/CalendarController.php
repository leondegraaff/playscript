<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\CalendarFeed;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * The own schedule in a calendar app. The address holds the secret, because
 * such an app cannot log in.
 */
class CalendarController extends Controller
{
    public function show(string $token): Response
    {
        $member = ProductionMember::query()->with('production', 'user')->where('calendar_token', $token)->firstOrFail();

        return response(($member->user->language ?? $member->production->language)->write(fn () => CalendarFeed::of($member)), headers: [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'inline; filename="rooster.ics"',
            'Cache-Control' => 'private, no-cache',
        ]);
    }

    /**
     * A new address; one that existed stops working.
     */
    public function store(Request $request, Production $production): RedirectResponse
    {
        $this->member($request, $production)->renewCalendar();

        return back();
    }

    public function destroy(Request $request, Production $production): RedirectResponse
    {
        $this->member($request, $production)->forceFill(['calendar_token' => null])->save();

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
