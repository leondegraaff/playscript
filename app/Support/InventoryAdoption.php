<?php

namespace App\Support;

use App\Models\InventoryUse;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\SetElement;
use Illuminate\Support\Collection;

/**
 * What a production has that is not in the inventory yet.
 */
class InventoryAdoption
{
    /**
     * Not in the inventory yet.
     *
     * @return Collection<string, Prop|SetElement|LookItem> by 'prop:12'
     */
    public static function options(Production $production, ProductionMember $member): Collection
    {
        $known = $production->inventoryUses()->whereNotNull('subject_id')->get()
            ->map(fn (InventoryUse $use) => "{$use->subject_type}:{$use->subject_id}")
            ->all();

        return self::things($production, $member)->reject(fn (Prop|SetElement|LookItem $thing, string $key) => in_array($key, $known, true));
    }

    /**
     * Everything of the departments this member leads or manages.
     *
     * @return Collection<string, Prop|SetElement|LookItem> by 'prop:12'
     */
    public static function things(Production $production, ProductionMember $member): Collection
    {
        /** @var list<Prop|SetElement|LookItem> $things */
        $things = [
            ...$production->props()->get(),
            ...$production->setElements()->get(),
            ...$production->lookItems()->with(['look.casting.character', 'look.casting.generation'])->get(),
        ];

        return collect($things)
            ->filter(fn (Prop|SetElement|LookItem $thing) => $member->canEditWork($thing))
            ->keyBy(fn (Prop|SetElement|LookItem $thing) => "{$thing->getMorphClass()}:{$thing->id}");
    }

    public static function isKnown(Prop|SetElement|LookItem $thing): bool
    {
        return $thing->inventoryUses()->exists();
    }
}
