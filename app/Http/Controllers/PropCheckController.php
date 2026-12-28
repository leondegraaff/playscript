<?php

namespace App\Http\Controllers;

use App\Enums\CheckRound;
use App\Models\Production;
use App\Models\PropCheck;
use App\Support\PropChecklist;
use App\Support\ShowDays;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Ticking off the props around a performance.
 */
class PropCheckController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $round = CheckRound::tryFrom($request->string('round')->toString()) ?? CheckRound::Preset;
        $days = ShowDays::of($production);
        $event = ShowDays::pick($days, $request->integer('event') ?: null);

        return Inertia::render('productions/departments/prop-checks', [
            'days' => ShowDays::options($days),
            'event' => $event?->id,
            'round' => $round->value,
            'scenes' => $event === null ? [] : PropChecklist::of($event, $round),
        ]);
    }

    public function update(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'event_id' => ['required', 'integer', Rule::in(ShowDays::of($production)->modelKeys())],
            'prop_id' => ['required', 'integer', Rule::exists('props', 'id')->where('production_id', $production->id)],
            'scene_id' => ['required', 'integer', Rule::exists('scenes', 'id')->where('production_id', $production->id)],
            'round' => ['required', Rule::enum(CheckRound::class)],
            'is_checked' => ['required', 'boolean'],
        ]);
        $key = collect($data)->except('is_checked')->all();

        if ($request->boolean('is_checked')) {
            // Two people at once make one tick.
            PropCheck::query()->insertOrIgnore([
                ...$key,
                'checked_by' => $production->memberFor($request->user())?->id,
                'checked_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            PropCheck::query()->where($key)->delete();
        }

        return back();
    }
}
