<?php

namespace App\Http\Controllers;

use App\Enums\SceneStatus;
use App\Models\Production;
use App\Models\Scene;
use App\Support\CueSync;
use App\Support\IdeaBoard;
use App\Support\IdeaUses;
use App\Support\RunningOrder;
use App\Support\ScenePlan;
use App\Support\ScriptTab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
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

        $plan = new ScenePlan($production);

        return Inertia::render('productions/scene-plan', [
            'rows' => $plan->rows(),
            'duration' => $plan->duration(),
            'characters' => $plan->characters->map->only('id', 'name')->values(),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $this->validated($request, $production);
        $idea = IdeaUses::asked($request, $production);

        DB::transaction(function () use ($production, $data, $idea): void {
            $production->lock();
            $scene = $production->scenes()->create([...Arr::except($data, 'characters'), 'status' => SceneStatus::Planned]);
            $scene->plannedCharacters()->sync($data['characters'] ?? []);
            RunningOrder::insert($production, $scene, null);

            if ($idea !== null) {
                IdeaUses::made($production, $idea, $scene);
            }
        });

        return back();
    }

    /**
     * Only the fields that are sent, so that two people can fill in one card.
     */
    public function update(Request $request, Production $production, Scene $planScene): RedirectResponse
    {
        $data = $this->validated($request, $production, 'sometimes');

        DB::transaction(function () use ($planScene, $data): void {
            $planScene->update(Arr::except($data, 'characters'));

            if (isset($data['characters'])) {
                $planScene->plannedCharacters()->sync($data['characters']);
            }
        });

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
     * Back to the board with ideas, out of the plan.
     */
    public function park(Request $request, Production $production, Scene $planScene): RedirectResponse
    {
        abort_if($planScene->status !== SceneStatus::Planned, 404);

        IdeaBoard::fromScene($production, $production->memberFor($request->user()) ?? abort(404), $planScene);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Production $production, string $presence = 'nullable'): array
    {
        $data = $request->validate([
            'title' => [$presence, 'required', 'string', 'max:255'],
            'setting' => [$presence, 'nullable', 'string', 'max:255'],
            'summary' => [$presence, 'nullable', 'string', 'max:'.Scene::SUMMARY_LENGTH],
            'planned_minutes' => [$presence, 'nullable', 'integer', 'min:1', 'max:240'],
            // A form without a choice sends one that is empty.
            'characters' => ['array'],
            'characters.*' => ['nullable', 'integer', Rule::exists('characters', 'id')->where('production_id', $production->id)],
        ]);

        if (isset($data['characters'])) {
            $data['characters'] = array_filter($data['characters']);
        }

        return $data;
    }
}
