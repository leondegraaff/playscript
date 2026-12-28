<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Models\Cue;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\SetElement;
use Illuminate\Database\Eloquent\Model;

/**
 * Names one piece of work, and where it opens.
 */
class WorkLink
{
    /** 'prop:12' */
    public static function key(Workable&Model $work): string
    {
        return $work->getMorphClass().':'.$work->getKey();
    }

    /**
     * The other way round, as the columns of a morph.
     *
     * @return array{workable_type: string|null, workable_id: int|null}
     */
    public static function columns(?string $key): array
    {
        [$type, $id] = $key === null ? [null, null] : explode(':', $key);

        return ['workable_type' => $type, 'workable_id' => $id === null ? null : (int) $id];
    }

    public static function url(Production $production, Workable&Model $work, ?ProductionMember $for = null): string
    {
        if ($work instanceof LookItem) {
            // A player has a page for every look of their own.
            if ($for?->canSeeLooks() === false) {
                return route('productions.looks.show', [$production, $work->look_id], false);
            }

            return route('productions.looks.index', [$production, 'open' => $work->look_id, 'item' => $work->id], false);
        }

        $page = match (true) {
            $work instanceof Prop => 'productions.props.index',
            $work instanceof SetElement => 'productions.set.index',
            $work instanceof Cue => 'productions.cues.index',
            default => 'productions.tasks.index',
        };

        return route($page, [$production, 'open' => $work->getKey()], false);
    }
}
