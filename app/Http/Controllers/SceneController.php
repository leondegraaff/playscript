<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Http\Requests\Script\SceneRequest;
use App\Models\Production;
use App\Models\Scene;
use App\Support\CueSync;
use App\Support\RunningOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class SceneController extends Controller
{
    public function store(SceneRequest $request, Production $production): RedirectResponse
    {
        DB::transaction(function () use ($request, $production): void {
            $production->lock();
            $scene = $production->scenes()->create($request->sceneAttributes());
            $scene->generations()->sync($request->generationIds());
            RunningOrder::insert($production, $scene, $request->integer('after') ?: null);
        });

        return back();
    }

    public function update(SceneRequest $request, Production $production, Scene $scene): RedirectResponse
    {
        DB::transaction(function () use ($request, $scene): void {
            $scene->update($request->sceneAttributes());
            $scene->generations()->sync($request->generationIds());
            $this->forgetGenerations($scene, $request->generationIds());
        });

        return back();
    }

    /**
     * A line is never of a generation that left the scene. Open editors hear
     * of it.
     *
     * @param  list<int>  $ids  none for a scene of everyone
     */
    private function forgetGenerations(Scene $scene, array $ids): void
    {
        $blocks = $scene->blocks()->reorder()->whereNotNull('generation_id')->whereNotIn('generation_id', $ids);

        if ($ids === [] || $blocks->doesntExist()) {
            return;
        }

        $scene->increment('text_version');
        $blocks->update(['generation_id' => null, 'version' => $scene->text_version, 'last_client' => null]);
    }

    public function destroy(Production $production, Scene $scene, SyncAttendees $attendees): RedirectResponse
    {
        DB::transaction(function () use ($production, $scene): void {
            RunningOrder::remove($production, $scene);
            $scene->delete();
            CueSync::sync($production);
        });
        $attendees->upcoming($production);

        return to_route('productions.script', $production);
    }
}
