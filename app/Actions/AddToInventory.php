<?php

namespace App\Actions;

use App\Enums\ItemKind;
use App\Models\InventoryItem;
use App\Models\InventoryUse;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\Prop;
use App\Models\SetElement;
use App\Models\User;
use App\Support\InventoryAdoption;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * What a production bought or made becomes the group's. The costs, the notes
 * and the owner stay behind, and so does a photo of a look: a player is on it.
 */
class AddToInventory
{
    /**
     * @param  list<Prop|SetElement|LookItem>  $things
     */
    public function handle(Production $production, User $by, array $things): int
    {
        $inventoryId = $production->inventory_id ?? abort(404);

        return DB::transaction(function () use ($production, $by, $things, $inventoryId): int {
            $production->lock();
            $count = 0;

            foreach ($things as $thing) {
                if (InventoryAdoption::isKnown($thing)) {
                    continue;
                }

                $item = new InventoryItem(['name' => $thing->name, 'kind' => ItemKind::of($thing)]);
                $item->forceFill(['inventory_id' => $inventoryId, 'created_by' => $by->id])->save();
                $this->copyPhoto($thing, $item);
                // It is with the production, so it has to be put away after.
                InventoryUse::query()->create([
                    'inventory_item_id' => $item->id,
                    'production_id' => $production->id,
                    'subject_type' => $thing->getMorphClass(),
                    'subject_id' => $thing->id,
                    'collected_at' => now(),
                    'collected_by' => $by->id,
                ]);
                $count++;
            }

            return $count;
        });
    }

    private function copyPhoto(Prop|SetElement|LookItem $thing, InventoryItem $item): void
    {
        $from = $thing instanceof LookItem ? null : $thing->photo_path;

        if ($from === null || ! Storage::exists($from)) {
            return;
        }

        $path = "inventories/{$item->inventory_id}/".Str::random(40).'.'.pathinfo($from, PATHINFO_EXTENSION);
        Storage::copy($from, $path);
        $item->photos()->create(['path' => $path]);
    }
}
