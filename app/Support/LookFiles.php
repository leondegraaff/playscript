<?php

namespace App\Support;

use App\Models\InventoryUse;
use App\Models\LookItem;
use App\Models\LookPhoto;
use App\Models\Production;
use Closure;
use Illuminate\Support\Facades\Storage;

/**
 * A look goes with its casting, and that goes with a character, a generation
 * or a member. The database clears the rows; this clears the files.
 */
class LookFiles
{
    /**
     * @template Result
     *
     * @param  Closure(): Result  $remove
     * @return Result
     */
    public static function during(Production $production, Closure $remove): mixed
    {
        $paths = LookPhoto::query()->whereRelation('look', 'production_id', $production->id)->pluck('path');
        $result = $remove();
        self::releaseItems($production);

        if ($paths->isNotEmpty()) {
            $left = LookPhoto::query()->whereRelation('look', 'production_id', $production->id)->pluck('path');
            Storage::delete($paths->diff($left)->values()->all());
        }

        return $result;
    }

    /** What came from the inventory for something that is gone. */
    private static function releaseItems(Production $production): void
    {
        $production->inventoryUses()
            ->where('subject_type', (new LookItem)->getMorphClass())
            ->whereNotIn('subject_id', LookItem::query()->select('id'))
            ->get()
            ->each(fn (InventoryUse $use) => $use->release());
    }
}
