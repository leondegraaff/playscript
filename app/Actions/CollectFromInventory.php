<?php

namespace App\Actions;

use App\Models\InventoryItem;
use App\Models\InventoryUse;
use App\Models\Production;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Somebody stands beside it and takes it along for a production. What was
 * chosen before goes first; the rest is for the production in general.
 */
class CollectFromInventory
{
    public function handle(Production $production, InventoryItem $item, int $quantity, User $by): void
    {
        DB::transaction(function () use ($production, $item, $quantity, $by): void {
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();
            $collected = ['collected_at' => now(), 'collected_by' => $by->id];
            $waiting = InventoryUse::query()
                ->where('inventory_item_id', $item->id)
                ->where('production_id', $production->id)
                ->whereNull('collected_at')
                ->whereNull('returned_at')
                ->orderBy('id')
                ->get();

            foreach ($waiting as $use) {
                $part = min($quantity, $use->quantity);

                if ($part === 0) {
                    break;
                }

                if ($part < $use->quantity) {
                    // The rest is still to be collected.
                    $use->replicate()->fill(['quantity' => $use->quantity - $part])->save();
                }

                $use->update(['quantity' => $part, ...$collected]);
                $quantity -= $part;
            }

            if ($quantity > 0) {
                InventoryUse::query()->create([
                    'inventory_item_id' => $item->id,
                    'production_id' => $production->id,
                    'quantity' => $quantity,
                    ...$collected,
                ]);
            }
        });
    }
}
