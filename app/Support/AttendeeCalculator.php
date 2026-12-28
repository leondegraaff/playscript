<?php

namespace App\Support;

use App\Enums\AttendeeSource;
use App\Models\Event;
use App\Models\Production;

/**
 * Who has to be at an event, and from when. Someone called twice comes for
 * the earliest time.
 */
class AttendeeCalculator
{
    private ?SceneCast $cast = null;

    public function __construct(private readonly Production $production, private readonly GroupResolver $groups) {}

    public static function of(Production $production): self
    {
        return new self($production, new GroupResolver($production));
    }

    /**
     * @return array<int, array{call_time: string, source: AttendeeSource}> by member
     */
    public function for(Event $event): array
    {
        $called = [];

        if ($event->kind->isOpenToSignup()) {
            return $called;
        }

        $call = function (int $memberId, string $time, AttendeeSource $source) use (&$called): void {
            if (! isset($called[$memberId]) || $time < $called[$memberId]['call_time']) {
                $called[$memberId] = ['call_time' => $time, 'source' => $source];
            }
        };

        foreach ($event->scenes as $scene) {
            $this->cast ??= new SceneCast($this->production);

            foreach ($this->cast->members($scene->pick()) as $memberId) {
                $call($memberId, $scene->start_time, AttendeeSource::Scene);
            }
        }

        foreach ($event->groups as $row) {
            foreach ($this->groups->members($row->group_type, $row->group_id) as $member) {
                $call($member->id, $row->call_time ?? $event->start_time, AttendeeSource::Group);
            }
        }

        return $called;
    }
}
