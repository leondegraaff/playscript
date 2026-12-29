<?php

namespace App\Concerns;

use App\Models\InventoryUse;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Work that something out of the inventory can be for.
 */
trait FromInventory
{
    public static function bootFromInventory(): void
    {
        static::deleting(fn (Model $work) => InventoryUse::query()
            ->where('subject_type', $work->getMorphClass())
            ->where('subject_id', $work->getKey())
            ->get()
            ->each(fn (InventoryUse $use) => $use->release()));
    }

    /**
     * @return MorphMany<InventoryUse, $this>
     */
    public function inventoryUses(): MorphMany
    {
        return $this->morphMany(InventoryUse::class, 'subject')->orderBy('id');
    }
}
