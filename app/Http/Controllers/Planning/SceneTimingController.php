<?php

namespace App\Http\Controllers\Planning;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Production;
use App\Models\SceneTiming;
use App\Support\Appearances;
use App\Support\SceneClock;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Clocks the scenes while the whole play is done.
 */
class SceneTimingController extends Controller
{
    public function index(Production $production, Event $event): Response
    {
        Gate::authorize('clock', $event);

        return Inertia::render('productions/planning/clock', [
            'event' => $event->only('id', 'date'),
            'steps' => array_map(fn (array $step) => [
                'key' => $step['key'],
                'label' => ucfirst(Appearances::place($step['scene'], $step['part_index'] === null ? [] : [$step['part_index']])),
                'title' => $step['part']->title ?? $step['scene']->title,
            ], $this->clock($production)->steps),
        ]);
    }

    /**
     * Everything this device clocked so far. Sending it again changes
     * nothing, so a lost connection is made up for by the next scene.
     */
    public function update(Request $request, Production $production, Event $event): JsonResponse
    {
        Gate::authorize('clock', $event);
        $data = $request->validate([
            'timings' => ['present', 'array', 'max:500'],
            'timings.*' => ['integer', 'min:1', 'max:14400'],
        ]);
        $steps = array_column($this->clock($production)->steps, null, 'key');

        DB::transaction(function () use ($production, $event, $data, $steps): void {
            $production->lock();

            foreach (array_intersect_key($data['timings'], $steps) as $key => $seconds) {
                $step = $steps[$key];
                $timing = SceneTiming::query()->firstOrNew(['event_id' => $event->id, 'scene_id' => $step['scene']->id, 'scene_part_id' => $step['part']?->id]);

                if ($timing->duration_seconds !== (int) $seconds) {
                    $timing->fill(['duration_seconds' => $seconds, 'words' => $step['words'], 'directions' => $step['directions'], 'measured_at' => now()])->save();
                }
            }
        });

        return response()->json(['saved' => count($data['timings'])]);
    }

    private function clock(Production $production): SceneClock
    {
        return new SceneClock($production, (new Appearances($production))->scenes);
    }
}
