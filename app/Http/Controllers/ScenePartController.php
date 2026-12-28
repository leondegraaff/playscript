<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Models\Block;
use App\Models\Production;
use App\Models\Scene;
use App\Models\ScenePart;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScenePartController extends Controller
{
    public function store(Request $request, Production $production, Scene $scene): RedirectResponse
    {
        $scene->parts()->create([
            ...$this->validated($request),
            'position' => (int) $scene->parts()->max('position') + 1,
        ]);

        return back();
    }

    public function update(Request $request, Production $production, Scene $scene, ScenePart $part): RedirectResponse
    {
        $part->update($this->validated($request));

        return back();
    }

    public function destroy(Production $production, Scene $scene, ScenePart $part, SyncAttendees $attendees): RedirectResponse
    {
        DB::transaction(function () use ($scene, $part): void {
            $scene = Scene::query()->whereKey($scene->id)->lockForUpdate()->sole();
            $scene->text_version++;
            $scene->save();

            // The text stays; open editors have to hear that the part is gone.
            Block::query()->where('scene_part_id', $part->id)->update([
                'scene_part_id' => null,
                'version' => $scene->text_version,
                'last_client' => null,
            ]);
            $part->delete();
        });
        $attendees->upcoming($production);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate(['title' => ['required', 'string', 'max:255']]);
    }
}
