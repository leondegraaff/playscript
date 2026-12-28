<?php

namespace App\Http\Controllers;

use App\Enums\SceneStatus;
use App\Models\Production;
use App\Models\Scene;
use App\Support\CueSync;
use App\Support\RunningOrder;
use App\Support\ScenePlan;
use App\Support\ScriptTab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The running order as cards, with the scenes that are not written yet. Only
 * for whoever writes; see ProductionPolicy::seePlan().
 */
class ScenePlanController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        ScriptTab::Plan->remember($request, $production);

        return Inertia::render('productions/scene-plan', ['rows' => ScenePlan::rows($production)]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $this->validated($request, $production);

        DB::transaction(function () use ($production, $data): void {
            $production->lock();
            $scene = $production->scenes()->create([...$data, 'status' => SceneStatus::Planned]);
            RunningOrder::insert($production, $scene, null);
        });

        return back();
    }

    /**
     * Only the fields that are sent, so that two people can fill in one card.
     */
    public function update(Request $request, Production $production, Scene $planScene): RedirectResponse
    {
        $planScene->update($this->validated($request, $production, 'sometimes'));

        return back();
    }

    /**
     * Takes the complete new order. One that misses something was made from an
     * old screen and is refused.
     */
    public function order(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate(['items' => ['present', 'array'], 'items.*' => ['integer']]);
        $ids = array_map(intval(...), $data['items']);

        DB::transaction(function () use ($production, $ids): void {
            $production->lock();
            RunningOrder::ensureComplete($production->planOrder()->pluck('id')->all(), $ids);
            RunningOrder::arrange($production, $ids);
            CueSync::sync($production);
        });

        return back();
    }

    /**
     * From here on the scene is there for everyone.
     */
    public function start(Production $production, Scene $planScene): RedirectResponse
    {
        DB::transaction(function () use ($production, $planScene): void {
            $production->lock();
            $planScene->refresh();

            // Someone else may have been first.
            if ($planScene->status === SceneStatus::Planned) {
                $planScene->update(['number' => Scene::nextNumber($production), 'status' => SceneStatus::Sketch]);
                CueSync::sync($production);
            }
        });

        return to_route('productions.scenes.show', [$production, $planScene]);
    }

    /**
     * Back to planned, as long as nobody did anything with the scene.
     */
    public function stop(Production $production, Scene $planScene): RedirectResponse
    {
        DB::transaction(function () use ($production, $planScene): void {
            $production->lock();

            if (in_array($planScene->id, ScenePlan::inUse($production), true)) {
                throw ValidationException::withMessages(['scene' => __('messages.scene_in_use', ['title' => $planScene->title])]);
            }

            $planScene->update(['number' => null, 'status' => SceneStatus::Planned]);
            CueSync::sync($production);
        });

        return back();
    }

    public function destroy(Production $production, Scene $planScene): RedirectResponse
    {
        abort_if($planScene->status !== SceneStatus::Planned, 404);

        DB::transaction(function () use ($production, $planScene): void {
            RunningOrder::remove($production, $planScene);
            $planScene->delete();
        });

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production, string $presence = 'nullable'): array
    {
        return $request->validate([
            'title' => [$presence, 'required', 'string', 'max:255'],
            'setting' => [$presence, 'nullable', 'string', 'max:255'],
            'summary' => [$presence, 'nullable', 'string', 'max:'.Scene::SUMMARY_LENGTH],
        ]);
    }
}
