<?php

namespace App\Support;

use App\Enums\SceneStatus;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Validation\ValidationException;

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
     * Planned scenes stay behind the row that they were behind.
     */
    public static function insert(Production $production, Scene|MusicItem $item, ?int $after): RunningOrderItem
    {
        $isPlanned = $item instanceof Scene && $item->status === SceneStatus::Planned;
        $ids = ($isPlanned ? $production->planOrder() : $production->runningOrder())->pluck('id')->values()->all();
        $index = array_search($after, $ids, true);
        $row = $production->planOrder()->create([
            'position' => (int) $production->planOrder()->max('position') + 1,
            'item_type' => $item->getMorphClass(),
            'item_id' => $item->id,
        ]);
        array_splice($ids, $index === false ? count($ids) : $index + 1, 0, [$row->id]);
        self::arrange($production, $ids);

        return $row->refresh();
    }

    /**
     * Puts the rows in this order. Someone who does not see the planned scenes
     * gives an order without them; those move along with the row before them.
     *
     * @param  array<int, int>  $ids
     */
    public static function arrange(Production $production, array $ids): void
    {
        $rows = $production->planOrder()->get()->keyBy('id');
        $isGiven = array_flip($ids);
        $behind = [];
        $last = 0;

        foreach ($rows as $id => $row) {
            if (isset($isGiven[$id])) {
                $last = $id;
            } else {
                $behind[$last][] = $row;
            }
        }

        $ordered = $behind[0] ?? [];

        foreach ($ids as $id) {
            array_push($ordered, $rows[$id], ...$behind[$id] ?? []);
        }

        foreach ($ordered as $position => $row) {
            $row->update(['position' => $position]);
        }
    }

    /**
     * @param  array<int, int|string>  $expected
     * @param  array<int, int>  $given
     */
    public static function ensureComplete(array $expected, array $given): void
    {
        sort($expected);
        sort($given);

        if ($expected !== $given) {
            throw ValidationException::withMessages(['items' => __('messages.running_order_changed')]);
        }
    }

    public static function remove(Production $production, Scene|MusicItem $item): void
    {
        $production->planOrder()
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
