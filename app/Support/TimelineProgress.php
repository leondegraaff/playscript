<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\ProgressSource;
use App\Enums\SceneStatus;
use App\Models\CandidateDate;
use App\Models\Event;
use App\Models\Production;
use App\Models\TimelinePeriod;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;

/**
 * How far a stream of work is, and whether that keeps up with the calendar.
 * A draft is not planned yet.
 */
class TimelineProgress
{
    /** How far progress may be behind the time that passed. */
    private const MARGIN = 0.15;

    /** @var Collection<int, Event> */
    private readonly Collection $events;

    /** @var Collection<int, CandidateDate> */
    private readonly Collection $dates;

    private ?DepartmentProgress $departments = null;

    public function __construct(private readonly Production $production)
    {
        $this->events = $production->events()->where('status', EventStatus::Published)->get();
        $this->dates = CandidateDate::query()->whereIn('availability_round_id', $production->availabilityRounds()->select('id'))->get();
    }

    /**
     * @return array{done: int|null, total: int|null, label: string|null, status: string|null, ticks: list<string>}
     */
    public function of(TimelinePeriod $period): array
    {
        [$done, $total, $label] = $this->count($period);

        return [
            'done' => $done,
            'total' => $total,
            'label' => $label,
            'status' => $this->status($period, $total === null || $total === 0 ? null : min((int) $done / $total, 1)),
            'ticks' => array_values($this->eventsOf($period)->pluck('date')->unique()->sort()->all()),
        ];
    }

    /**
     * @return array{int|null, int|null, string|null}
     */
    private function count(TimelinePeriod $period): array
    {
        $source = $period->progress_source;

        [$done, $total] = match ($source) {
            ProgressSource::ScenesWritten => [
                $this->production->scenes()->where('status', '!=', SceneStatus::Sketch)->count(),
                $this->production->scenes()->count(),
            ],
            ProgressSource::DepartmentWork => array_values($this->departments()->of($period->department ?? Department::Props)),
            ProgressSource::DatesPlanned => $this->planned($period),
            ProgressSource::Manual => [$period->manual_done ?? 0, $period->manual_total ?? 0],
            ProgressSource::None => [null, null],
        };

        if ($source === ProgressSource::None) {
            $isPerformance = $period->has(EventKind::Performance);
            $count = $this->eventsOf($period)->filter(fn (Event $event) => ! $isPerformance || $event->kind === EventKind::Performance)->count();

            return [null, null, $count === 0 ? null : trans_choice($isPerformance ? 'planning.timeline.performances' : 'planning.timeline.events', $count)];
        }

        return [$done, $total, __("planning.timeline.{$source->value}", ['done' => $done, 'total' => $total, 'unit' => $period->manual_unit ?? ''])];
    }

    /** Read once, for all streams. */
    private function departments(): DepartmentProgress
    {
        return $this->departments ??= new DepartmentProgress($this->production);
    }

    /**
     * The dates that people were asked for in this period, and on how many of
     * those something is planned.
     *
     * @return array{int, int}
     */
    private function planned(TimelinePeriod $period): array
    {
        $kinds = $period->event_kinds ?? [];
        $dates = $this->dates
            ->filter(fn (CandidateDate $date) => $this->isWithin($period, $date->date)
                && ($kinds === [] || $date->kind === null || $period->has($date->kind)))
            ->unique(fn (CandidateDate $date) => "{$date->date} {$date->start_time}");
        $events = $kinds === [] ? $this->events : $this->eventsOf($period);

        return [
            $dates->filter(fn (CandidateDate $date) => $events->contains(fn (Event $event) => $event->date === $date->date
                && $event->start_time < $date->end_time && $event->end_time > $date->start_time))->count(),
            $dates->count(),
        ];
    }

    /**
     * @return Collection<int, Event>
     */
    private function eventsOf(TimelinePeriod $period): Collection
    {
        return $this->events->filter(fn (Event $event) => $period->has($event->kind) && $this->isWithin($period, $event->date));
    }

    private function isWithin(TimelinePeriod $period, string $date): bool
    {
        return $period->start_date <= $date && $date <= $period->end_date;
    }

    private function status(TimelinePeriod $period, ?float $progress): ?string
    {
        $today = LocalClock::today();

        if ($today < $period->start_date) {
            return 'not_started';
        }

        // Without a count there is nothing to compare.
        if ($progress === null) {
            return null;
        }

        $start = CarbonImmutable::parse($period->start_date);
        $days = $start->diffInDays($period->end_date);
        $passed = $days <= 0 ? 1 : min($start->diffInDays($today) / $days, 1);

        // Rounded, so that exactly fifteen points is still in time.
        return round($passed - $progress, 6) > self::MARGIN ? 'behind' : 'on_track';
    }
}
