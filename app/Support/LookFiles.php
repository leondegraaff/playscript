<?php

namespace App\Support;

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

        if ($paths->isNotEmpty()) {
            $left = LookPhoto::query()->whereRelation('look', 'production_id', $production->id)->pluck('path');
            Storage::delete($paths->diff($left)->values()->all());
        }

        return $result;
    }
}
