<?php

namespace App\Actions;

use App\Models\PracticeStat;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\LocalClock;
use Illuminate\Support\Facades\DB;

/**
 * Counts a scene that was practised to its end. After a new revision the
 * count starts again. What was kept on a device comes later, with its day.
 */
class PracticeCounter
{
    public function handle(ProductionMember $member, Scene $scene, int $times = 1, ?string $on = null): PracticeStat
    {
        return DB::transaction(function () use ($member, $scene, $times, $on): PracticeStat {
            ProductionMember::query()->whereKey($member->id)->lockForUpdate()->first();
            $revision = self::revision($member);
            $stat = PracticeStat::query()->firstOrNew(['production_member_id' => $member->id, 'scene_id' => $scene->id]);

            $stat->fill([
                'count' => $stat->exists && $stat->since_revision === $revision ? $stat->count + $times : $times,
                'last_practiced_on' => max($stat->last_practiced_on ?? '', min($on ?? LocalClock::today(), LocalClock::today())),
                'since_revision' => $revision,
            ])->save();

            return $stat;
        });
    }

    /** The number of the last one, or 0 before the first. */
    public static function revision(ProductionMember $member): int
    {
        return (int) $member->production->revisions()->value('number');
    }
}
