<?php

namespace App\Support;

use App\Models\Block;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * Who says a line. In a scene of two generations it may be open which of the
 * two players that is; then nobody does, until the line has a generation.
 */
readonly class LineCast
{
    /** @var Collection<int, Collection<int, Casting>> by character */
    private Collection $castings;

    public function __construct(Production $production)
    {
        $this->castings = Casting::query()
            ->whereIn('character_id', Character::query()->where('production_id', $production->id)->select('id'))
            ->with(['character', 'generation'])
            ->orderBy('id')
            ->get()
            ->toBase()
            ->groupBy('character_id');
    }

    public function of(Block $block, Scene $scene): ?Casting
    {
        $playing = $this->playing($block, $scene);

        return $playing->unique('production_member_id')->count() === 1 ? $playing->first() : null;
    }

    /** Whether it takes a generation to know who says it. */
    public function isOpen(Block $block, Scene $scene): bool
    {
        return $block->generation_id === null
            && $this->playing($block, $scene)->unique('production_member_id')->count() > 1;
    }

    /**
     * Everyone who may say it.
     *
     * @return Collection<int, Casting>
     */
    public function playing(Block $block, Scene $scene): Collection
    {
        return $this->playingAs($block->character_id, $block, $scene);
    }

    /**
     * Everyone who may be this character at that point.
     *
     * @return Collection<int, Casting>
     */
    public function playingAs(?int $characterId, Block $block, Scene $scene): Collection
    {
        $castings = $characterId === null ? collect() : $this->castings->get($characterId, collect());
        $generations = $block->generation_id === null
            ? $scene->generations->pluck('id')
            : collect([$block->generation_id]);

        return $castings->filter(fn (Casting $casting) => $casting->generation_id === null
            || $generations->isEmpty()
            || $generations->contains($casting->generation_id))->values();
    }
}
