<?php

namespace App\Support;

use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class RunningOrder
{
    /**
     * The evening from start to end, for the interface.
     *
     * @return list<array<string, mixed>>
     */
    public static function toArray(Production $production): array
    {
        return array_values($production->runningOrder()
            ->with(['item' => fn (MorphTo $item) => $item->morphWith([Scene::class => ['generations', 'parts']])])
            ->get()
            ->map(fn (RunningOrderItem $row) => [
                'id' => $row->id,
                'scene' => $row->item instanceof Scene ? self::scene($row->item) : null,
                'music' => $row->item instanceof MusicItem ? [
                    ...$row->item->only('id', 'title'),
                    'seconds' => $row->item->seconds(),
                    'has_recording' => $row->item->recording_duration_ms !== null,
                ] : null,
            ])
            ->all());
    }

    /**
     * Adds a scene or music item after the given row, or at the end.
     */
    public static function insert(Production $production, Scene|MusicItem $item, ?int $after): RunningOrderItem
    {
        $rows = $production->runningOrder()->get();
        $index = $rows->search(fn (RunningOrderItem $row) => $row->id === $after);
        $position = $index === false ? $rows->count() : $index + 1;

        foreach ($rows->values() as $i => $row) {
            $row->update(['position' => $i < $position ? $i : $i + 1]);
        }

        return $production->runningOrder()->create([
            'position' => $position,
            'item_type' => $item->getMorphClass(),
            'item_id' => $item->id,
        ]);
    }

    public static function remove(Production $production, Scene|MusicItem $item): void
    {
        $production->runningOrder()
            ->where('item_type', $item->getMorphClass())
            ->where('item_id', $item->id)
            ->delete();
    }

    /**
     * @return array<string, mixed>
     */
    private static function scene(Scene $scene): array
    {
        return [
            'id' => $scene->id,
            'number' => $scene->number,
            'title' => $scene->title,
            'setting' => $scene->setting,
            'status' => $scene->status->value,
            'generations' => $scene->generations->map->only('id', 'letter')->values()->all(),
            'parts' => $scene->parts->map->only('id', 'title')->values()->all(),
        ];
    }
}
