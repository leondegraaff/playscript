<?php

namespace App\Support;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Production;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The text that the director puts in the group chat, so in the language of the
 * production. A draft never gets in.
 */
class ScheduleMessage
{
    public static function event(Event $event): ?string
    {
        if (! $event->isPublished()) {
            return null;
        }

        return $event->production->language->write(fn () => self::ofEvent($event));
    }

    private static function ofEvent(Event $event): string
    {
        $kind = (string) __("planning.kind.{$event->kind->value}");

        return implode("\n", array_filter([
            "{$kind} ".EventText::day($event->date).", {$event->start_time} ".__('planning.message_until')." {$event->end_time}",
            $event->label() === $kind ? null : $event->label(),
            $event->location,
            route('productions.planning.events.show', [$event->production, $event]),
        ]));
    }

    /**
     * What is still to come.
     *
     * @param  Collection<int, Event>  $events
     */
    public static function schedule(Production $production, Collection $events): ?string
    {
        return $production->language->write(fn () => self::ofSchedule($production, $events));
    }

    /**
     * @param  Collection<int, Event>  $events
     */
    private static function ofSchedule(Production $production, Collection $events): ?string
    {
        $lines = $events
            ->filter(fn (Event $event) => $event->status === EventStatus::Published && $event->date >= LocalClock::today())
            ->sortBy(fn (Event $event) => "{$event->date} {$event->start_time}")
            ->map(fn (Event $event) => Str::ucfirst(EventText::shortDay($event->date))." {$event->start_time}: ".EventText::what($event));

        return $lines->isEmpty() ? null : implode("\n", [
            __('planning.message_title', ['production' => $production->name]),
            ...$lines,
            route('productions.planning.schedule', $production),
        ]);
    }
}
