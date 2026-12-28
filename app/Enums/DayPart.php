<?php

namespace App\Enums;

use App\Models\Event;

/** For how much of a build day someone signs up. */
enum DayPart: string
{
    case Whole = 'whole';
    case FirstHalf = 'first_half';
    case SecondHalf = 'second_half';

    /** Halfway, on the quarter. */
    public static function halfway(Event $event): string
    {
        [$start, $end] = array_map(
            fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2),
            [$event->start_time, $event->end_time],
        );
        $middle = $start + intdiv(intdiv($end - $start, 2), 15) * 15;

        return sprintf('%02d:%02d', intdiv($middle, 60), $middle % 60);
    }

    public function startsAt(Event $event): string
    {
        return $this === self::SecondHalf ? self::halfway($event) : $event->start_time;
    }

    /** 'Hele dag', 'Tot 15:00' or 'Vanaf 15:00'. */
    public function label(Event $event): string
    {
        return __("planning.part_of_day.{$this->value}", ['time' => self::halfway($event)]);
    }
}
