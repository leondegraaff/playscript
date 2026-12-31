<?php

namespace App\Support;

use App\Models\CharacterImage;
use App\Models\InventoryUse;
use App\Models\LookItem;
use App\Models\LookPhoto;
use App\Models\Production;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

/**
 * A look goes with its casting, and that goes with a character, a generation
 * or a member. The images of a dossier go with the character. The database
 * clears the rows; this clears the files.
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
        $paths = self::paths($production);
        $result = $remove();
        self::releaseItems($production);

        if ($paths->isNotEmpty()) {
            Storage::delete($paths->diff(self::paths($production))->values()->all());
        }

        return $result;
    }

    /**
     * @return Collection<int, string>
     */
    private static function paths(Production $production): Collection
    {
        return LookPhoto::query()->whereRelation('look', 'production_id', $production->id)->toBase()->pluck('path')
            ->concat(CharacterImage::query()->where('production_id', $production->id)->toBase()->pluck('path'));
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
