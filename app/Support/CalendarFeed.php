<?php

namespace App\Support;

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\DayPart;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\ProductionMember;
use Carbon\CarbonImmutable;
use DateTimeZone;
use Illuminate\Support\Collection;

/**
 * The own schedule as iCalendar (RFC 5545): published events only, at the
 * times this member has to be there.
 */
class CalendarFeed
{
    public static function of(ProductionMember $member): string
    {
        $rows = EventAttendee::query()
            ->where('production_member_id', $member->id)
            ->where('response', '!=', AttendeeResponse::Cancelled)
            ->whereRelation('event', 'status', EventStatus::Published)
            ->with(['event.scenes.scene', 'event.scenes.part', 'event.scenes.generation'])
            ->get()
            ->sortBy(fn (EventAttendee $row) => "{$row->event->date} {$row->call_time}")
            ->values();
        $zone = (string) config('app.local_timezone');

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//'.self::escape((string) config('app.name')).'//NL',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'X-WR-CALNAME:'.self::escape($member->production->name),
            "X-WR-TIMEZONE:{$zone}",
            'REFRESH-INTERVAL;VALUE=DURATION:PT1H',
            'X-PUBLISHED-TTL:PT1H',
            ...self::timezone($zone, $rows),
        ];

        foreach ($rows as $row) {
            array_push($lines, ...self::event($member, $row, $zone));
        }

        return implode('', array_map(self::fold(...), [...$lines, 'END:VCALENDAR']));
    }

    /**
     * @return list<string>
     */
    private static function event(ProductionMember $member, EventAttendee $row, string $zone): array
    {
        $event = $row->event;
        $url = route('productions.planning.events.show', [$member->production, $event]);
        $changed = max($event->updated_at, $row->updated_at)?->utc()->format('Ymd\THis\Z') ?? now()->utc()->format('Ymd\THis\Z');
        $location = implode(', ', array_filter([$event->location, $event->address]));
        $description = implode("\n", array_filter([
            $row->call_time === $event->start_time || $row->source === AttendeeSource::Slot ? null : (string) __('mail.notice.starts', ['time' => $event->start_time]),
            $event->bring_along === null ? null : (string) __('planning.bring_along', ['what' => $event->bring_along]),
            $event->message,
            $url,
        ]));

        return array_values(array_filter([
            'BEGIN:VEVENT',
            "UID:event-{$event->id}-{$member->id}@".(parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost'),
            "DTSTAMP:{$changed}",
            "LAST-MODIFIED:{$changed}",
            "DTSTART;TZID={$zone}:".self::local($event->date, $row->call_time),
            "DTEND;TZID={$zone}:".self::local($event->date, self::end($event, $row)),
            'SUMMARY:'.self::escape(EventText::what($event)),
            $location === '' ? null : 'LOCATION:'.self::escape($location),
            'DESCRIPTION:'.self::escape($description),
            "URL:{$url}",
            'END:VEVENT',
        ]));
    }

    private static function end(Event $event, EventAttendee $row): string
    {
        $end = match (true) {
            $row->source === AttendeeSource::Slot => CarbonImmutable::parse("{$event->date} {$row->call_time}")->addMinutes((int) $event->slot_minutes)->format('H:i'),
            $row->part_of_day === DayPart::FirstHalf => DayPart::halfway($event),
            default => $event->end_time,
        };

        return max($end, $row->call_time);
    }

    /**
     * Every change of the clock around the events, as it really was.
     *
     * @param  Collection<int, EventAttendee>  $rows
     * @return list<string>
     */
    private static function timezone(string $name, Collection $rows): array
    {
        $dates = $rows->map(fn (EventAttendee $row) => $row->event->date);
        $from = CarbonImmutable::parse($dates->min() ?? LocalClock::today())->subYear()->getTimestamp();
        $until = CarbonImmutable::parse($dates->max() ?? LocalClock::today())->addYear()->getTimestamp();
        $changes = (new DateTimeZone($name))->getTransitions($from, $until) ?: [];
        $lines = ['BEGIN:VTIMEZONE', "TZID:{$name}"];
        $before = $changes[0]['offset'] ?? 0;

        foreach ($changes as $change) {
            $kind = $change['isdst'] ? 'DAYLIGHT' : 'STANDARD';
            array_push(
                $lines,
                "BEGIN:{$kind}",
                // On the clock as it was just before.
                'DTSTART:'.gmdate('Ymd\THis', $change['ts'] + $before),
                'TZOFFSETFROM:'.self::offset($before),
                'TZOFFSETTO:'.self::offset($change['offset']),
                "TZNAME:{$change['abbr']}",
                "END:{$kind}",
            );
            $before = $change['offset'];
        }

        return [...$lines, 'END:VTIMEZONE'];
    }

    private static function offset(int $seconds): string
    {
        return ($seconds < 0 ? '-' : '+').gmdate('Hi', abs($seconds));
    }

    private static function local(string $date, string $time): string
    {
        return str_replace('-', '', $date).'T'.str_replace(':', '', $time).'00';
    }

    private static function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n", "\r"], ['\\\\', '\\;', '\\,', '\\n', '\\n', '\\n'], $text);
    }

    /**
     * At most 75 bytes to a line, and never half a character.
     */
    private static function fold(string $line): string
    {
        $folded = '';

        while (strlen($line) > 75) {
            $part = mb_strcut($line, 0, 75, 'UTF-8');
            $folded .= "{$part}\r\n";
            $line = ' '.substr($line, strlen($part));
        }

        return "{$folded}{$line}\r\n";
    }
}
