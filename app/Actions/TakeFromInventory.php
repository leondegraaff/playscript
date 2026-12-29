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
            $chosen = [
                'inventory_item_id' => $item->id,
                'production_id' => $production->id,
                'subject_type' => $subject?->getMorphClass(),
                'subject_id' => $subject?->getKey(),
                'returned_at' => null,
            ];
            // More than one row when only a part was collected.
            $rows = InventoryUse::query()->where($chosen)->orderBy('id')->get()
                ->sortBy(fn (InventoryUse $row) => $row->collected_at === null ? 0 : 1)->values();
            $use = $rows->first() ?? new InventoryUse([...$chosen, 'quantity' => 0]);
            $rest = $quantity - (int) $rows->slice(1)->sum('quantity');

            if ($rest < 1) {
                // Fewer than there were collected.
                $use = $rows->pop() ?? $use;
                $rows->each(fn (InventoryUse $row) => $row->delete());
                $rest = $quantity;
            }

            $use->fill(['quantity' => $rest])->save();

            if ($subject instanceof Workable && $subject->statusGroup() === StatusGroup::Todo) {
                // All three kinds have this status.
                $subject->update(['status' => 'found']);
            }

            return $use;
        });
    }
}
