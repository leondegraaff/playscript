<?php

namespace App\Actions;

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Production;
use App\Support\Group;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveEvent
{
    public function __construct(private readonly SyncAttendees $attendees, private readonly TrackEventChanges $changes, private readonly SyncSlots $slots) {}

    /**
     * @param  array<string, mixed>  $data  as App\Http\Requests\Planning\EventRequest leaves it
     */
    public function handle(Production $production, Event $event, array $data, bool $publish): Event
    {
        DB::transaction(fn () => $this->changes->during($event, function () use ($production, $event, $data, $publish): void {
            $event->fill($data['event']);

            if ($publish && ! $event->isPublished()) {
                $event->fill(['status' => EventStatus::Published, 'published_at' => now()]);
            }

            $production->events()->save($event);

            $event->groups()->delete();
            $event->groups()->createMany(array_map(fn (array $row) => [
                ...Group::fromKey($row['key'])->columns(),
                'call_time' => $row['call_time'] ?? null,
                'note' => $row['note'] ?? null,
            ], $data['groups']));

            $event->scenes()->delete();
            $event->scenes()->createMany($data['scenes']);

            $event->tasks()->delete();
            $event->tasks()->createMany($data['tasks']);
            $this->ensureRoom($event);
            $this->slots->handle($event);

            $event->moments()->delete();
            $event->moments()->createMany($data['moments']);

            $this->attendees->handle($event);
        }));

        return $event;
    }

    /**
     * Whoever signed up keeps the place.
     */
    private function ensureRoom(Event $event): void
    {
        $signed = $event->attendees()->where('source', AttendeeSource::Signup)->where('response', '!=', AttendeeResponse::Cancelled)->count();

        if ($event->helpers_needed !== null && $signed > $event->helpers_needed) {
            throw ValidationException::withMessages(['helpers_needed' => trans_choice('planning.already_signed_up', $signed)]);
        }
    }
}
