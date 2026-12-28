<?php

namespace App\Support;

use App\Models\EventChange;
use Illuminate\Support\Collection;

/**
 * Several changes to one event as the one that counts: what someone knew, and
 * what holds now. What was put back is no change.
 *
 * @phpstan-type Change array{kind: string, before: array<string, mixed>|null, after: array<string, mixed>|null}
 */
class ChangeDigest
{
    /**
     * @param  Collection<int, EventChange>  $changes  of one member, oldest first
     * @return list<Change>
     */
    public static function of(Collection $changes): array
    {
        $digest = [];

        foreach ($changes->groupBy(fn (EventChange $change) => ($change->after ?? $change->before ?? [])['event_id'] ?? "row {$change->id}") as $group) {
            $before = $group->first()?->before;
            $after = $group->last()?->after;

            if ($before === $after || (($after ?? $before)['date'] ?? '') < LocalClock::today()) {
                continue;
            }

            $digest[] = [
                'kind' => $before === null ? 'added' : ($after === null ? 'removed' : 'changed'),
                'before' => $before,
                'after' => $after,
            ];
        }

        usort($digest, fn (array $a, array $b) => self::moment($a) <=> self::moment($b));

        return $digest;
    }

    /**
     * @param  Change  $change
     */
    private static function moment(array $change): string
    {
        $now = $change['after'] ?? $change['before'] ?? [];

        return "{$now['date']} {$now['call_time']}";
    }
}
