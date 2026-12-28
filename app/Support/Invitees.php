<?php

namespace App\Support;

use App\Models\Event;
use App\Models\EventGroup;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * Who may take a place at a build day or fitting.
 */
class Invitees
{
    /**
     * @return Collection<int, ProductionMember>
     */
    public static function of(Event $event, ?GroupResolver $groups = null): Collection
    {
        return ($groups ?? new GroupResolver($event->production))
            ->union($event->groups->map(fn (EventGroup $row) => $row->group())->all());
    }
}
