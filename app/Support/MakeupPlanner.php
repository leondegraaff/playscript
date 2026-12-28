<?php

namespace App\Support;

use App\Enums\AttendeeResponse;
use App\Models\Event;
use App\Models\Look;
use App\Models\MakeupPlan;
use App\Models\MakeupSlot;
use App\Models\Production;

/**
 * Who sits in which chair before an evening. As long as nobody changed
 * anything that is a proposal, which is not stored. After that only who has
 * to come changes: a new one goes last, and who does not come is left out.
 */
class MakeupPlanner
{
    /** Without anyone called earlier, make-up starts this long before the play. */
    private const START_BEFORE = 75;

    public readonly Appearances $appearances;

    public readonly MakeupPlan $plan;

    /** @var list<MakeupSlot> by chair, in order; not all of them need be stored */
    public array $slots;

    /** @var array<int, Look> by member, in the order in which they come on */
    private readonly array $players;

    public function __construct(private readonly Production $production, public readonly Event $event)
    {
        $this->appearances = new Appearances($production);
        $this->players = $this->players();
        $this->plan = MakeupPlan::query()->where('event_id', $event->id)->first()
            ?? new MakeupPlan(['event_id' => $event->id, 'start_time' => $this->startTime()]);
        $this->slots = $this->merge($this->plan->exists ? array_values($this->plan->slots()->get()->all()) : []);
    }

    /** A new proposal: whatever was changed is gone. */
    public function propose(): void
    {
        $this->slots = $this->merge([]);
    }

    /**
     * To another place in the same or another chair.
     */
    public function move(int $memberId, int $chair, int $position): void
    {
        $chairs = $this->byChair();
        $moved = null;

        foreach ($chairs as $number => $slots) {
            foreach ($slots as $index => $slot) {
                if ($slot->production_member_id === $memberId) {
                    $moved = $slot;
                    array_splice($chairs[$number], $index, 1);
                }
            }
        }

        if ($moved !== null) {
            array_splice($chairs[$chair], $position, 0, [$moved]);
            $this->arrange($chairs);
        }
    }

    public function slotOf(int $memberId): ?MakeupSlot
    {
        return collect($this->slots)->firstWhere('production_member_id', $memberId);
    }

    /** Fewer chairs: who sat there goes to the end of another. */
    public function useChairs(int $chairs): void
    {
        $this->plan->chairs = $chairs;
        $this->slots = $this->merge($this->slots);
    }

    /** Whether someone has changed the proposal, or released it. */
    public function isAdjusted(): bool
    {
        return $this->plan->exists && $this->plan->slots()->exists();
    }

    /** From here on it is no longer just a proposal. */
    public function save(): void
    {
        $this->plan->save();
        $this->plan->slots()->whereNotIn('production_member_id', array_keys($this->players))->delete();

        foreach ($this->slots as $slot) {
            $this->plan->slots()->updateOrCreate(
                ['production_member_id' => $slot->production_member_id],
                $slot->only('look_id', 'chair', 'position', 'duration_minutes', 'done_at', 'told_time'),
            );
        }
    }

    /**
     * @param  list<MakeupSlot>  $kept
     * @return list<MakeupSlot>
     */
    private function merge(array $kept): array
    {
        $chairs = array_fill(1, $this->plan->chairs, []);
        $waiting = $this->players;
        $kept = array_filter($kept, fn (MakeupSlot $slot) => isset($this->players[$slot->production_member_id]));

        foreach ($kept as $slot) {
            $look = $this->players[$slot->production_member_id];
            $slot->fill(['look_id' => $look->id])->setRelation('look', $look);
            unset($waiting[$slot->production_member_id]);

            if (isset($chairs[$slot->chair])) {
                $chairs[$slot->chair][] = $slot;
            }
        }

        // From a chair that is no longer there, and then who is new.
        $last = [
            ...array_filter($kept, fn (MakeupSlot $slot) => ! isset($chairs[$slot->chair])),
            ...array_map(fn (Look $look) => (new MakeupSlot([
                'production_member_id' => $look->casting->production_member_id,
                'look_id' => $look->id,
                'duration_minutes' => (int) $look->makeup_minutes,
            ]))->setRelation('look', $look), array_values($waiting)),
        ];

        foreach ($last as $slot) {
            $taken = array_map(fn (array $slots) => array_sum(array_map(fn (MakeupSlot $slot) => $slot->duration_minutes, $slots)), $chairs);
            asort($taken);
            $chairs[(int) array_key_first($taken)][] = $slot;
        }

        return $this->arrange($chairs);
    }

    /**
     * @param  array<int, list<MakeupSlot>>  $chairs
     * @return list<MakeupSlot>
     */
    private function arrange(array $chairs): array
    {
        $this->slots = [];

        foreach ($chairs as $chair => $slots) {
            foreach ($slots as $position => $slot) {
                $this->slots[] = $slot->fill(['chair' => $chair, 'position' => $position]);
            }
        }

        return $this->slots;
    }

    /**
     * @return array<int, list<MakeupSlot>>
     */
    private function byChair(): array
    {
        $chairs = array_fill(1, $this->plan->chairs, []);

        foreach ($this->slots as $slot) {
            $chairs[$slot->chair][] = $slot;
        }

        return $chairs;
    }

    /**
     * Everyone who is called and needs make-up, with the look they need first.
     *
     * @return array<int, Look>
     */
    private function players(): array
    {
        $called = $this->event->attendees()->where('response', '!=', AttendeeResponse::Cancelled)->pluck('production_member_id');

        return $this->production->looks()
            ->whereNotNull('makeup_minutes')
            ->whereHas('casting', fn ($query) => $query->whereIn('production_member_id', $called))
            ->with(['casting.character', 'casting.generation', 'casting.productionMember'])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (Look $look) => $this->appearances->start($look->casting))
            ->unique(fn (Look $look) => $look->casting->production_member_id)
            ->keyBy(fn (Look $look) => $look->casting->production_member_id)
            ->all();
    }

    private function startTime(): string
    {
        $first = $this->event->attendees()->whereIn('production_member_id', array_keys($this->players))->min('call_time');
        $first = $first === null ? null : substr((string) $first, 0, 5);

        return $first !== null && $first < $this->event->start_time
            ? $first
            : TimeOfDay::at(max(0, TimeOfDay::minutes($this->event->start_time) - self::START_BEFORE));
    }
}
