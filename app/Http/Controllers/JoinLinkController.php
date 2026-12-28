<?php

namespace App\Http\Controllers;

use App\Models\JoinLink;
use App\Models\Production;
use App\Support\Job;
use App\Support\LocalClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class JoinLinkController extends Controller
{
    /** Turns it on, or changes it; the address stays the same. */
    public function update(Request $request, Production $production): RedirectResponse
    {
        abort_if($production->closed_at !== null, 409);

        $data = $request->validate([
            'until' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.LocalClock::today()],
            'options' => ['required', 'array'],
            'options.*' => ['string', 'distinct', Rule::in(array_keys(Job::options($production)))],
        ]);

        $link = $production->joinLink ?? new JoinLink;
        $link->fill(['until' => $data['until'], 'options' => array_values($data['options'])]);

        if (! $link->exists) {
            $link->renew();
        }

        $production->joinLink()->save($link);

        return back();
    }

    /** A new address makes the previous one useless. */
    public function renew(Production $production): RedirectResponse
    {
        $link = $production->joinLink ?? abort(404);
        $link->renew();
        $link->save();

        return back();
    }

    public function destroy(Production $production): RedirectResponse
    {
        $production->joinLink?->delete();

        return back();
    }
}
