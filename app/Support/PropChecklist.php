<?php

namespace App\Support;

use App\Enums\CheckRound;
use App\Models\Annotation;
use App\Models\Event;
use App\Models\Prop;
use App\Models\PropCheck;
use App\Models\Scene;

/**
 * Per scene what has to be ticked off in one round of one evening.
 */
class PropChecklist
{
    /**
     * @return list<array{scene: array<string, mixed>, props: list<array{id: int, name: string, location: string|null, is_checked: bool}>}>
     */
    public static function of(Event $event, CheckRound $round): array
    {
        $props = $event->production->props()->whereNull('orphaned_at')->get()->keyBy('id');
        $places = Annotation::query()
            ->join('blocks', 'blocks.id', '=', 'annotations.block_id')
            ->where('subject_type', 'prop')
            ->whereIn('subject_id', $props->keys())
            ->distinct()
            ->get(['blocks.scene_id', 'annotations.subject_id'])
            ->groupBy('scene_id');
        $checked = PropCheck::query()->where('event_id', $event->id)->where('round', $round)->get()
            ->keyBy(fn (PropCheck $check) => "{$check->scene_id}:{$check->prop_id}");

        $scenes = Scene::inOrder($event->production);
        $seen = [];
        $list = [];

        // Putting back is once, after the last scene that needs it.
        foreach ($round === CheckRound::Strike ? $scenes->reverse() : $scenes as $scene) {
            $ids = $places->get($scene->id)?->pluck('subject_id') ?? collect();

            if ($round === CheckRound::Strike) {
                $ids = $ids->diff($seen);
                $seen = [...$seen, ...$ids];
            }

            $rows = $props->only($ids->all())->map(fn (Prop $prop) => [
                ...$prop->only('id', 'name', 'location'),
                'is_checked' => $checked->has("{$scene->id}:{$prop->id}"),
            ]);

            if ($rows->isNotEmpty()) {
                $list[] = ['scene' => $scene->only('id', 'number', 'title'), 'props' => array_values($rows->all())];
            }
        }

        return $round === CheckRound::Strike ? array_reverse($list) : $list;
    }
}
