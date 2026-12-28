<?php

namespace App\Support;

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\MakeupPlan;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Database\Eloquent\Collection;

/**
 * The days on which the whole play is done, for the lists that belong to one
 * evening. A draft is nobody's business here.
 */
class ShowDays
{
    /**
     * @return Collection<int, Event>
     */
    public static function of(Production $production): Collection
    {
        return $production->events()
            ->where('status', EventStatus::Published)
            ->whereIn('kind', array_filter(EventKind::cases(), fn (EventKind $kind) => $kind->isWholePlay()))
            ->get();
    }

    /**
     * Those of which this member may see the make-up: players only what was
     * released.
     *
     * @return Collection<int, Event>
     */
    public static function withMakeup(Production $production, ProductionMember $member): Collection
    {
        $days = self::of($production);

        return $member->canSeeLooks() ? $days : $days->whereIn('id', MakeupPlan::query()
            ->whereIn('event_id', $days->modelKeys())
            ->whereNotNull('released_at')
            ->pluck('event_id'));
    }

    /**
     * The one that was asked for, or else the next one, or the last.
     *
     * @param  Collection<int, Event>  $days
     */
    public static function pick(Collection $days, ?int $id): ?Event
    {
        return $days->firstWhere('id', $id)
            ?? $days->first(fn (Event $event) => $event->date >= LocalClock::today())
            ?? $days->last();
    }

    /**
     * @param  Collection<int, Event>  $days
     * @return list<array{id: int, date: string, label: string, start_time: string}>
     */
    public static function options(Collection $days): array
    {
        return array_values($days->map(fn (Event $event) => [
            'id' => $event->id,
            'date' => $event->date,
            'label' => $event->title ?? (string) __("planning.kind.{$event->kind->value}"),
            'start_time' => $event->start_time,
        ])->all());
    }
}
