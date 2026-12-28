<?php

namespace App\Support;

use App\Models\Cue;
use App\Models\Production;
use Illuminate\Support\Facades\DB;

/**
 * Keeps the cues equal to the marks in the script and the numbers in the
 * running order. A cue that is no longer there stays until someone removes it.
 */
class CueSync
{
    public static function sync(Production $production): void
    {
        DB::transaction(function () use ($production): void {
            $production->lock();
            $places = CuePlaces::of($production);
            $cues = $production->cues()->get();

            foreach ($cues as $cue) {
                $source = $places->sourceOf($cue);

                if ($source !== null) {
                    $cue->forceFill(['scene_id' => $source['scene_id'], 'script_text' => $source['text'], 'orphaned_at' => null]);
                } elseif ($cue->isFromScript() || $cue->scene_id === null) {
                    $cue->orphaned_at ??= now();
                }

                $cue->save();
            }

            $new = $places->sorted(collect([
                ...array_map(fn (string $id) => self::make(['mark_id' => $id], $places->marks[$id]), array_diff(array_keys($places->marks), $cues->pluck('mark_id')->all())),
                ...array_map(fn (int $id) => self::make(['music_item_id' => $id], $places->music[$id]), array_diff(array_keys($places->music), $cues->pluck('music_item_id')->all())),
            ]));

            foreach ($new as $cue) {
                CueNumberer::number($cue, $cues, $places);
                $production->cues()->save($cue);
                $cues->push($cue);
            }
        });
    }

    /**
     * @param  array<string, string|int>  $link
     * @param  array<string, mixed>  $source
     */
    private static function make(array $link, array $source): Cue
    {
        return (new Cue)->forceFill([...$link, 'kind' => $source['kind'], 'scene_id' => $source['scene_id'], 'script_text' => $source['text']]);
    }
}
