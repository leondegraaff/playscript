<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Models\Annotation;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;

/**
 * The numbers in running order, each with its place. A number belongs to the
 * scene before it. Is it marked in the text of the scene before or after it,
 * then that is where it sounds.
 */
class MusicPlaces
{
    /**
     * @return list<MusicPlace>
     */
    public static function of(Production $production): array
    {
        $rows = $production->runningOrder()->with('item')->get()
            ->map(fn (RunningOrderItem $row) => $row->item)
            ->filter()
            ->values()
            ->all();
        $marks = Annotation::query()
            ->where('type', AnnotationType::Music)
            ->where('subject_type', (new MusicItem)->getMorphClass())
            ->whereIn('subject_id', $production->musicItems()->select('id'))
            ->with('block')
            ->get()
            ->sortBy('block.position')
            ->groupBy(fn (Annotation $mark) => "{$mark->subject_id}-{$mark->block->scene_id}");
        $places = [];

        foreach ($rows as $index => $item) {
            if (! $item instanceof MusicItem) {
                continue;
            }

            $before = self::scene(array_reverse(array_slice($rows, 0, $index)));
            $after = self::scene(array_slice($rows, $index + 1));
            $place = new MusicPlace($item, $before ?? $after, $before === null ? MusicPlace::BEFORE : MusicPlace::AFTER);

            foreach (array_filter([$before, $after]) as $scene) {
                $mark = $marks->get("{$item->id}-{$scene->id}")?->first();

                if ($mark !== null) {
                    $place = new MusicPlace($item, $scene, MusicPlace::IN, $mark->block_id);

                    break;
                }
            }

            $places[] = $place;
        }

        return $places;
    }

    /**
     * What sounds while someone practises this scene.
     *
     * @return list<MusicPlace>
     */
    public static function playedIn(Scene $scene): array
    {
        return array_values(array_filter(self::of($scene->production), fn (MusicPlace $place) => $place->scene?->id === $scene->id
            && $place->item->play_in_practice
            && $place->item->recording_path !== null));
    }

    /**
     * @param  array<int, mixed>  $items
     */
    private static function scene(array $items): ?Scene
    {
        foreach ($items as $item) {
            if ($item instanceof Scene) {
                return $item;
            }
        }

        return null;
    }
}
