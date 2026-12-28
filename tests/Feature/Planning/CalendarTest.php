<?php

use App\Models\Event;
use App\Models\ProductionMember;
use App\Support\CalendarFeed;
use Tests\Support\November;

beforeEach(function () {
    $this->travelTo('2026-11-02 09:00');
    $this->november = new November;
});

/**
 * Reads the feed the way a calendar does: unfolds, and checks that every line
 * and component is well formed.
 *
 * @return list<array<string, string>> the events
 */
function events(string $feed): array
{
    expect($feed)->toEndWith("END:VCALENDAR\r\n")->and(str_replace("\r\n", '', $feed))->not->toContain("\n", "\r");

    foreach (explode("\r\n", $feed) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75)->and(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }

    [$open, $events, $event] = [[], [], []];

    foreach (explode("\r\n", rtrim(str_replace("\r\n ", '', $feed))) as $line) {
        expect($line)->toMatch('/^[A-Z-]+(;[A-Z-]+=[^:;]+)*:/');
        [$name, $value] = explode(':', $line, 2);

        if ($name === 'BEGIN') {
            $open[] = $value;
            $event = $value === 'VEVENT' ? [] : $event;
        } elseif ($name === 'END') {
            expect(array_pop($open))->toBe($value);
            $value === 'VEVENT' && $events[] = $event;
        } else {
            $event[$name] = $value;
        }
    }

    expect($open)->toBe([]);

    foreach ($events as $each) {
        expect($each)->toHaveKeys(['UID', 'DTSTAMP', 'SUMMARY']);
    }

    expect(array_unique(array_column($events, 'UID')))->toHaveCount(count($events));

    return $events;
}

function feedOf(ProductionMember $member): string
{
    test()->actingAs($member->user)->post(route('productions.planning.calendar.store', $member->production))->assertRedirect();
    auth()->logout();

    return $member->fresh()->calendarUrl();
}

test('the feed has the published events with the own times', function () {
    $november = $this->november;
    $november->save(['location' => 'Grote zaal, boven', 'message' => "Neem mee; je tekst\nén schoenen met een flink lange omschrijving erbij", 'publish' => true]);
    $november->save(['date' => '2026-11-17']);
    $feed = $this->get(feedOf($november->players['Pien']))->assertOk()->assertHeader('content-type', 'text/calendar; charset=utf-8')->getContent();
    $events = events($feed);

    expect($events)->toHaveCount(1)
        ->and($events[0]['DTSTART;TZID=Europe/Amsterdam'])->toBe('20261110T201500')
        ->and($events[0]['DTEND;TZID=Europe/Amsterdam'])->toBe('20261110T213000')
        ->and($events[0]['SUMMARY'])->toBe('Repetitie · Scène 4 en 1')
        ->and($events[0]['LOCATION'])->toBe('Grote zaal\, boven')
        ->and($events[0]['DESCRIPTION'])->toStartWith('Aanvang 19:30\nNeem mee\; je tekst\nén schoenen');
    expect($feed)->toContain("BEGIN:STANDARD\r\nDTSTART:20261025T030000\r\nTZOFFSETFROM:+0200\r\nTZOFFSETTO:+0100", "BEGIN:DAYLIGHT\r\nDTSTART:20270328T020000\r\nTZOFFSETFROM:+0100\r\nTZOFFSETTO:+0200");
});

test('the feed follows changes and cancellations', function () {
    $november = $this->november;
    $event = $november->save(['publish' => true]);
    $url = feedOf($november->players['Pien']);

    $this->actingAs($november->director->user)->put(route('productions.planning.events.update', [$november->production, $event]), $november->rehearsal(['scenes' => [$november->row('1', '19:45')]]));
    auth()->logout();
    expect(events($this->get($url)->getContent())[0]['DTSTART;TZID=Europe/Amsterdam'])->toBe('20261110T194500');

    $this->actingAs($november->players['Pien']->user)->put(route('productions.planning.events.respond', [$november->production, $event]), ['response' => 'cancelled', 'reason' => 'Ziek']);
    auth()->logout();
    expect(events($this->get($url)->getContent()))->toBe([]);
});

test('a fitting takes as long as the slot', function () {
    $november = $this->november;
    $november->save(['kind' => 'fitting', 'department' => 'wardrobe', 'scenes' => [], 'slot_minutes' => 20, 'slot_assignment' => 'self', 'groups' => [['key' => 'cast']], 'publish' => true]);
    $event = Event::query()->sole();
    $this->actingAs($november->players['Pien']->user)->put(route('productions.planning.events.slots.take', [$november->production, $event, $event->slots[1]]))->assertSessionHasNoErrors();

    $row = events(CalendarFeed::of($november->players['Pien']))[0];
    expect($row['DTSTART;TZID=Europe/Amsterdam'])->toBe('20261110T195000')->and($row['DTEND;TZID=Europe/Amsterdam'])->toBe('20261110T201000');
});

test('a new secret or none ends the old address', function () {
    $pien = $this->november->players['Pien'];
    $old = feedOf($pien);
    $new = feedOf($pien);

    $this->get($old)->assertNotFound();
    $this->get($new)->assertOk();
    $this->actingAs($pien->user)->delete(route('productions.planning.calendar.destroy', $pien->production));
    $this->get($new)->assertNotFound();
});

test('only the member sees the own address', function () {
    [$pien, $selma] = [$this->november->players['Pien'], $this->november->players['Selma']];
    feedOf($pien);
    $token = $pien->fresh()->calendar_token;

    $this->actingAs($pien->user)->get(route('notifications.edit'))->assertInertia(fn ($page) => $page->where('calendars.0.url', route('calendar', $token)));
    foreach ([$selma, $this->november->director] as $other) {
        $this->actingAs($other->user);
        foreach ([route('notifications.edit'), route('productions.planning.mine', $pien->production), route('productions.planning.schedule', $pien->production)] as $url) {
            $this->get($url)->assertDontSee($token);
        }
    }
});
