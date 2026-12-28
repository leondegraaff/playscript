<?php

namespace App\Concerns;

use App\Models\IdeaUse;
use App\Support\IdeaUses;
use Illuminate\Database\Eloquent\Model;

/**
 * What can come from an idea. When it goes, the idea stays and only the
 * reference goes.
 */
trait UsedByIdeas
{
    public static function bootUsedByIdeas(): void
    {
        static::deleted(fn (Model $thing) => IdeaUse::query()
            ->where('usable_type', IdeaUses::typeOf($thing))
            ->where('usable_id', $thing->getKey())
            ->delete());
    }
}
