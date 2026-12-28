<?php

namespace App\Actions;

use App\Jobs\SendScheduleChanges;
use App\Models\Event;
use App\Models\EventChange;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\LocalClock;
use Closure;

/**
 * Notes for whom a published event changes, and what: the own time, not the
 * start of the event. Drafts and the past leave no trace.
 */
class TrackEventChanges
{
    public function during(Event $event, Closure $change): void
    {
        $before = $this->seenBy($event);
        $change();

        if ($before === null) {
            return;
        }

        $exists = Event::query()->whereKey($event->id)->exists();
        $after = $exists ? $this->seenBy($event, true) ?? [] : [];

        $last = null;
        // Whoever makes the change knows of it.
        $author = ProductionMember::query()
            ->where('production_id', $event->production_id)
            ->where('user_id', auth()->id() ?? 0)
            ->value('id');

        foreach (array_keys($before + $after) as $memberId) {
            $was = $before[$memberId] ?? null;
            $is = $after[$memberId] ?? null;

            if ($was === $is) {
                continue;
            }

            $change = EventChange::query()->create([
                'production_id' => $event->production_id,
                'event_id' => $exists ? $event->id : null,
                'production_member_id' => $memberId,
                'kind' => $was === null ? 'added' : ($is === null ? 'removed' : 'changed'),
                'before' => $was,
                'after' => $is,
                'notified_at' => $memberId === $author ? now() : null,
            ]);
            $last = $change->notified_at === null ? $change : $last;
        }

        if ($last !== null) {
            SendScheduleChanges::dispatch(Production::query()->findOrFail($event->production_id), $last->id);
        }
    }

    /**
     * @return array<int, array<string, int|string|null>>|null by member; null when nobody knows of the event
     */
    private function seenBy(Event $event, bool $isAfter = false): ?array
    {
        $event = Event::query()->with(['attendees', 'scenes.scene', 'scenes.part', 'scenes.generation'])->find($event->id);

        if ($event === null || ! $event->isPublished() || (! $isAfter && $event->date < LocalClock::today())) {
            return null;
        }

        $seen = [];

        foreach ($event->attendees as $attendee) {
            $seen[$attendee->production_member_id] = [
                'event_id' => $event->id,
                'label' => $event->label(),
                'date' => $event->date,
                'call_time' => $attendee->call_time,
                'end_time' => $event->end_time,
                'location' => $event->location,
            ];
        }

        return $seen;
    }
}
