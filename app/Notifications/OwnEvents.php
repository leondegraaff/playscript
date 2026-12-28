<?php

namespace App\Notifications;

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\ProductionMember;
use App\Support\EventText;
use App\Support\LocalClock;
use App\Support\NoticeText;

/**
 * A list of events with the times of the reader.
 */
abstract class OwnEvents extends Notice
{
    /**
     * @param  list<int>  $eventIds
     */
    public function __construct(ProductionMember $member, public array $eventIds)
    {
        parent::__construct($member);
    }

    public function text(): ?NoticeText
    {
        $production = $this->member->production;
        $events = $production->events()
            ->whereKey($this->eventIds)
            ->where('status', EventStatus::Published)
            ->where('date', '>=', LocalClock::today())
            ->with(['scenes.scene', 'scenes.part', 'scenes.generation', 'attendees' => fn ($query) => $query->where('production_member_id', $this->member->id)])
            ->get()
            ->reject(fn (Event $event) => $event->attendees->first()?->hasCancelled() ?? false)
            ->sortBy(fn (Event $event) => "{$event->date} ".($event->attendees->first()->call_time ?? $event->start_time))
            ->values();

        if ($events->isEmpty()) {
            return null;
        }

        return new NoticeText(
            $this->subject(count($events)),
            array_values($events->map(fn (Event $event) => $this->item($event, $event->attendees->first()))->all()),
            __($events->count() === 1 ? 'mail.notice.to_event' : 'mail.notice.to_schedule'),
            $events->count() === 1
                ? route('productions.planning.events.show', [$production, $events->sole()])
                : route('productions.planning.mine', $production),
        );
    }

    abstract protected function subject(int $count): string;

    /**
     * @return array{title: string, lines: list<string>}
     */
    private function item(Event $event, ?EventAttendee $own): array
    {
        $time = $own->call_time ?? $event->start_time;

        return [
            'title' => EventText::moment($event->date, $time),
            'lines' => array_values(array_filter([
                EventText::what($event),
                $time === $event->start_time || ! ($own?->source->isDerived() ?? false) ? null : (string) __('mail.notice.starts', ['time' => $event->start_time]),
                $event->location,
                match (true) {
                    $own !== null => null,
                    $event->kind === EventKind::Fitting => (string) __('mail.notice.choose_slot'),
                    $event->signup_deadline !== null => (string) __('mail.notice.sign_up_until', ['date' => EventText::day($event->signup_deadline)]),
                    default => (string) __('mail.notice.sign_up'),
                },
                $event->message,
            ])),
        ];
    }
}
