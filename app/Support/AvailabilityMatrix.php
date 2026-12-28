<?php

namespace App\Support;

use App\Enums\AvailabilityStatus;
use App\Models\Absence;
use App\Models\Availability;
use App\Models\AvailabilityConfirmation;
use App\Models\AvailabilityRound;
use App\Models\AvailabilityRoundGroup;
use App\Models\CandidateDate;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Who can come when. Someone who has not confirmed has not answered, whatever
 * they filled in so far; being away counts regardless.
 */
class AvailabilityMatrix
{
    /** @var Collection<int, AvailabilityRound> */
    public readonly Collection $rounds;

    /** @var array<int, array<int, Availability>> by date and member */
    private array $exceptions = [];

    /** @var array<int, array<int, Carbon>> by round and member */
    private array $confirmed = [];

    /** @var array<int, array<int, int>> by round and member */
    private array $asked = [];

    /** @var Collection<int, Collection<int, Absence>> by member */
    private Collection $absences;

    public function __construct(Production $production, private readonly GroupResolver $groups)
    {
        $this->rounds = AvailabilityRound::query()
            ->where('production_id', $production->id)
            ->with(['groups', 'dates.availabilities', 'confirmations'])
            ->orderBy('id')
            ->get()
            ->toBase();

        foreach ($this->rounds as $round) {
            foreach ($round->dates as $date) {
                $this->exceptions[$date->id] = $date->availabilities->keyBy('production_member_id')->all();
            }

            $this->confirmed[$round->id] = $round->confirmations
                ->mapWithKeys(fn (AvailabilityConfirmation $row) => [$row->production_member_id => $row->confirmed_at])
                ->all();

            $this->asked[$round->id] = $this->membersOf($round)->pluck('id')->flip()->all();
        }

        $this->absences = Absence::query()
            ->whereIn('production_member_id', $production->members()->select('id'))
            ->orderBy('from_date')
            ->get()
            ->toBase()
            ->groupBy('production_member_id');
    }

    public static function of(Production $production): self
    {
        return new self($production, new GroupResolver($production));
    }

    /**
     * @return Collection<int, ProductionMember>
     */
    public function membersOf(AvailabilityRound $round): Collection
    {
        return $this->groups->union($round->groups->map(fn (AvailabilityRoundGroup $row) => $row->group())->all());
    }

    public function isAsked(int $memberId, AvailabilityRound $round): bool
    {
        return isset($this->asked[$round->id][$memberId]);
    }

    /**
     * What counts for the director.
     */
    public function answer(int $memberId, CandidateDate $date): Answer
    {
        if ($this->isAway($memberId, $date->date)) {
            return new Answer(AvailabilityStatus::No);
        }

        return $this->hasAnswered($memberId, $date) ? $this->filledIn($memberId, $date) : new Answer(AvailabilityStatus::None);
    }

    /**
     * What someone sees in their own list: yes until they say otherwise.
     */
    public function filledIn(int $memberId, CandidateDate $date): Answer
    {
        $row = $this->exceptions[$date->id][$memberId] ?? null;

        return $row === null
            ? new Answer(AvailabilityStatus::Yes)
            : new Answer($row->status, $row->from_time, $row->until_time);
    }

    /**
     * A date that was added after confirming has not been seen yet.
     */
    public function hasAnswered(int $memberId, CandidateDate $date): bool
    {
        $confirmed = $this->confirmed[$date->availability_round_id][$memberId] ?? null;

        return $confirmed !== null
            && ($date->created_at <= $confirmed || isset($this->exceptions[$date->id][$memberId]));
    }

    public function isAway(int $memberId, string $date): bool
    {
        return $this->absencesOf($memberId)->contains(
            fn (Absence $absence) => $absence->from_date <= $date && $date <= $absence->until_date,
        );
    }

    /**
     * @return Collection<int, Absence>
     */
    public function absencesOf(int $memberId): Collection
    {
        return $this->absences->get($memberId, collect());
    }

    /**
     * For an event: the answer on the date that was put forward for that time.
     */
    public function on(int $memberId, string $date, string $start, string $end): Answer
    {
        $answer = new Answer($this->isAway($memberId, $date) ? AvailabilityStatus::No : AvailabilityStatus::None);

        foreach ($this->rounds as $round) {
            foreach ($round->dates as $candidate) {
                if ($answer->status === AvailabilityStatus::None
                    && $this->isAsked($memberId, $round)
                    && $candidate->overlaps($date, $start, $end)) {
                    $answer = $this->answer($memberId, $candidate);
                }
            }
        }

        return $answer;
    }
}
