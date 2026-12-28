<?php

namespace App\Support;

use App\Models\Block;
use App\Models\Comment;
use App\Models\Cue;
use App\Models\EventScene;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Models\SceneTiming;
use App\Models\SetState;
use App\Models\TechState;
use Illuminate\Database\Eloquent\Builder;

/**
 * The evening with the scenes that are not written yet.
 */
class ScenePlan
{
    /**
     * @return list<array<string, mixed>>
     */
    public static function rows(Production $production): array
    {
        $scenes = $production->planScenes()->get()->keyBy('id');
        $music = $production->musicItems()->get()->keyBy('id');
        $inUse = array_flip(self::inUse($production));

        return array_values($production->planOrder()->get()
            ->map(fn (RunningOrderItem $row) => [
                'id' => $row->id,
                'scene' => $row->item_type === 'scene' ? self::scene($scenes[$row->item_id], isset($inUse[$row->item_id])) : null,
                'music' => $row->item_type === 'scene' ? null : self::music($music[$row->item_id]),
            ])
            ->all());
    }

    /**
     * The started scenes that hold something: text, or the work of a
     * department, a comment or an event. Those do not become planned again,
     * because then all of that would be gone from sight.
     *
     * @return list<int>
     */
    public static function inUse(Production $production): array
    {
        $words = Block::query()->where(fn (Builder $block) => $block
            ->where('plain_text', '<>', '')
            ->orWhereNotNull('speaker')
            ->orWhereNotNull('character_id'));
        $ids = [];

        foreach ([$words, Comment::query(), Cue::query(), EventScene::query(), SceneTiming::query(), SetState::query(), TechState::query()] as $things) {
            array_push($ids, ...$things->whereIn('scene_id', $production->scenes()->select('id'))->distinct()->pluck('scene_id')->all());
        }

        return array_values(array_unique($ids));
    }

    /**
     * @return array<string, mixed>
     */
    private static function scene(Scene $scene, bool $isInUse): array
    {
        return [
            ...$scene->only('id', 'number', 'title', 'setting', 'summary'),
            'status' => $scene->status->value,
            'is_in_use' => $isInUse,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function music(MusicItem $music): array
    {
        return [...$music->only('id', 'title'), 'seconds' => $music->seconds()];
    }
}
