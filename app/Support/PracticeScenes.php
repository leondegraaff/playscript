<?php

namespace App\Support;

use App\Models\Block;
use App\Models\Casting;
use App\Models\Production;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * The scenes in running order, and in which of them a member speaks.
 */
readonly class PracticeScenes
{
    /** @var Collection<int, Scene> */
    public Collection $all;

    /** @var array<int, array<int, true>> by member and scene */
    private array $speaks;

    public function __construct(Production $production)
    {
        $this->all = Scene::inOrder($production)->toBase();
        $scenes = $this->all->keyBy('id');
        $cast = new LineCast($production);
        $speaks = [];
        $blocks = Block::query()
            ->whereIn('scene_id', $scenes->keys())
            ->whereNotNull('character_id')
            ->distinct()
            ->get(['scene_id', 'character_id', 'generation_id']);

        foreach ($blocks as $block) {
            /** @var Scene $scene */
            $scene = $scenes->get($block->scene_id);
            $cast->playing($block, $scene)->each(function (Casting $casting) use (&$speaks, $scene): void {
                $speaks[$casting->production_member_id][$scene->id] = true;
            });
        }

        $this->speaks = $speaks;
    }

    /**
     * @return Collection<int, Scene>
     */
    public function of(int $memberId): Collection
    {
        return $this->all->filter(fn (Scene $scene) => isset($this->speaks[$memberId][$scene->id]))->values();
    }
}
