<?php

namespace App\Actions;

use App\Contracts\Workable;
use App\Enums\StatusGroup;
use App\Models\InventoryItem;
use App\Models\InventoryUse;
use App\Models\Production;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * A production takes something, for a thing in the script or in general. Too
 * many is allowed: people decide who goes first.
 */
class TakeFromInventory
{
    /** What something can be for, as the morph map names it. */
    public const SUBJECTS = ['prop', 'set_element', 'look_item'];

    /**
     * @param  (Workable&Model)|null  $subject
     */
    public function handle(Production $production, InventoryItem $item, int $quantity, ?Model $subject = null): InventoryUse
    {
        return DB::transaction(function () use ($production, $item, $quantity, $subject): InventoryUse {
            // Once for each thing: a second click changes the number.
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();
            $use = InventoryUse::query()->firstOrNew([
                'inventory_item_id' => $item->id,
                'production_id' => $production->id,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'returned_at' => null,
            ]);
            $use->fill(['quantity' => $quantity])->save();

            if ($subject instanceof Workable && $subject->statusGroup() === StatusGroup::Todo) {
                // All three kinds have this status.
                $subject->update(['status' => 'found']);
            }

            return $use;
        });
    }
}
