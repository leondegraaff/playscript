<?php

namespace App\Support;

use App\Models\Look;

/**
 * The looks that go when a role is given to nobody.
 */
class LostLooks
{
    /**
     * Only those that hold something.
     *
     * @return list<array{name: string, photos: int, items: int}>
     */
    public static function of(CastingPlan $plan): array
    {
        $emptied = $plan->changes()->whereNull('member_id');

        if ($emptied->isEmpty()) {
            return [];
        }

        return array_values(Look::query()
            ->whereHas('casting', fn ($castings) => $castings->whereIn('character_id', $emptied->pluck('character_id')))
            ->with('casting.character', 'casting.generation')
            ->withCount(['photos', 'items'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Look $look) => $emptied->has(CastingPlan::key($look->casting->character_id, $look->casting->generation_id))
                && ($look->getAttribute('photos_count') + $look->getAttribute('items_count') > 0
                    || $look->description !== null || $look->makeup_note !== null))
            ->map(fn (Look $look) => [
                'name' => $look->name(),
                'photos' => (int) $look->getAttribute('photos_count'),
                'items' => (int) $look->getAttribute('items_count'),
            ])
            ->all());
    }
}
