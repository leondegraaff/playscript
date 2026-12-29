<?php

namespace App\Support;

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\TaskStatus;
use App\Models\Production;
use App\Models\Task;
use App\Models\TaskPeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * The first performance, and the deadlines that were counted from it. They
 * only move when the director says so.
 */
class Premiere
{
    /**
     * The first performance in the schedule, or else the day that was filled
     * in. A draft is nobody's business, and a run-through is no premiere.
     */
    public static function date(Production $production): ?string
    {
        return self::scheduled($production) ?? $production->premiere_on;
    }

    /**
     * What the director is asked: the day changed, and there is something to
     * move along.
     *
     * @return array{from: string, to: string, deadlines: int, periods: int}|null
     */
    public static function change(Production $production): ?array
    {
        $from = $production->premiere_on;
        $to = self::scheduled($production);

        if ($from === null || $to === null || $from === $to) {
            return null;
        }

        $deadlines = self::deadlines($production)->count();
        $periods = self::periods($production)->count();

        return $deadlines + $periods === 0 ? null : compact('from', 'to', 'deadlines', 'periods');
    }

    /**
     * After every change in the schedule. Without anything to move there is
     * nothing to ask either.
     */
    public static function settle(Production $production): void
    {
        $to = self::scheduled($production);

        if ($to !== null && self::change($production) === null) {
            $production->forceFill(['premiere_on' => $to])->save();
        }
    }

    /**
     * Moves everything that is still to be done, or leaves it where it is.
     * Only from and to the days that the director saw: a second click, or a
     * schedule that changed meanwhile, does nothing.
     */
    public static function follow(Production $production, string $from, string $to, bool $moves): void
    {
        DB::transaction(function () use ($production, $from, $to, $moves): void {
            $production->lock();
            $production->refresh();

            if ($production->premiere_on !== $from || self::scheduled($production) !== $to) {
                return;
            }

            if ($moves) {
                $days = self::days($from, $to);
                self::deadlines($production)->get()->each(fn (Task $task) => $task->update(['due_date' => self::shift($task->due_date, $days)]));
                self::periods($production)->get()->each(fn (TaskPeriod $period) => $period->update([
                    'start_date' => self::shift($period->start_date, $days),
                    'end_date' => self::shift($period->end_date, $days),
                ]));
            }

            $production->forceFill(['premiere_on' => $to])->save();
        });
    }

    /** How many days the second is after the first. */
    public static function days(string $from, string $to): int
    {
        return (int) CarbonImmutable::parse($from, 'UTC')->diffInDays(CarbonImmutable::parse($to, 'UTC'));
    }

    /**
     * @return ($date is null ? null : string)
     */
    public static function shift(?string $date, int $days): ?string
    {
        return $date === null ? null : CarbonImmutable::parse($date, 'UTC')->addDays($days)->toDateString();
    }

    private static function scheduled(Production $production): ?string
    {
        return $production->events()
            ->where('kind', EventKind::Performance)
            ->where('status', EventStatus::Published)
            ->first()?->date;
    }

    /**
     * @return HasMany<Task, Production>
     */
    private static function deadlines(Production $production): HasMany
    {
        return $production->tasks()->whereNotNull('due_date')->where('status', '!=', TaskStatus::Done);
    }

    /**
     * @return HasMany<TaskPeriod, Production>
     */
    private static function periods(Production $production): HasMany
    {
        return $production->taskPeriods()->where(fn (Builder $query) => $query->whereNotNull('start_date')->orWhereNotNull('end_date'));
    }
}
