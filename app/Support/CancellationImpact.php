<?php

namespace App\Support;

use App\Enums\AvailabilityStatus;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventScene;

/**
 * What a cancellation does to a rehearsal: the scenes that miss someone, and
 * who would now come for nothing.
 */
class CancellationImpact
{
    public function __construct(private readonly SceneCast $cast) {}

    /**
     * @return array{scenes: list<array<string, mixed>>, only_for: list<string>, called: int}
     */
    public function of(Event $event, EventAttendee $cancelled): array
    {
        $gone = $event->attendees->filter(fn (EventAttendee $attendee) => $attendee->hasCancelled())->pluck('production_member_id')->flip();
        $answer = fn (int $id) => new Answer($gone->has($id) ? AvailabilityStatus::No : AvailabilityStatus::Yes);
        $scenes = [];
        $elsewhere = $hit = collect();

        foreach ($event->scenes as $row) {
            /** @var EventScene $row */
            $needs = $this->cast->needs($row->pick());
            $members = $this->cast->members($row->pick());
            $isHit = in_array($cancelled->production_member_id, $members, true);

            if ($isHit) {
                $hit = $hit->merge($members);
            } else {
                $elsewhere = $elsewhere->merge($members);
            }

            $scenes[] = [
                'id' => $row->id,
                'start_time' => $row->start_time,
                'label' => $row->label(),
                'title' => $row->scene->title,
                'is_hit' => $isHit,
                ...SceneReadiness::on($needs, $answer)->toArray(),
            ];
        }

        $byGroup = $event->groups->flatMap(fn ($row) => $this->groupMembers($event, $row->group()));
        $onlyFor = $hit->unique()->diff($elsewhere)->diff($byGroup)->reject(fn (int $id) => $gone->has($id));

        return [
            'scenes' => $scenes,
            'only_for' => array_values($event->attendees
                ->filter(fn (EventAttendee $attendee) => $onlyFor->contains($attendee->production_member_id))
                ->map(fn (EventAttendee $attendee) => $attendee->member->display_name)
                ->sort()
                ->all()),
            'called' => $event->attendees->count(),
        ];
    }

    private ?GroupResolver $groups = null;

    /**
     * @return list<int>
     */
    private function groupMembers(Event $event, Group $group): array
    {
        $this->groups ??= new GroupResolver($event->production);

        return array_values($this->groups->members($group->type, $group->id)->pluck('id')->all());
    }
}
