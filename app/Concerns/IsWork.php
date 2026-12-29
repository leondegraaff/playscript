<?php

namespace App\Concerns;

use App\Enums\StatusGroup;
use App\Jobs\SendAssignments;
use App\Models\ProductionMember;
use App\Models\User;
use App\Models\WorkAssignment;
use App\Support\LocalClock;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * What every model behind App\Contracts\Workable has in common.
 */
trait IsWork
{
    /** Whoever is given something by someone else hears about it. */
    public static function bootIsWork(): void
    {
        static::saved(function (self $work): void {
            if (! $work->wasRecentlyCreated && ! $work->wasChanged('owner_member_id')) {
                return;
            }

            $key = ['work_type' => $work->getMorphClass(), 'work_id' => $work->id];
            WorkAssignment::query()->where($key)->whereNotIn('production_member_id', $work->helperIds())->delete();
            $work->tellOf($work->owner()->first());
        });
    }

    /** That there is something to do, once and not to who gave it. */
    protected function tellOf(?ProductionMember $member): void
    {
        if ($member?->user_id !== null && Auth::check() && $member->user_id !== Auth::id()) {
            $row = WorkAssignment::query()->create(['production_member_id' => $member->id, 'work_type' => $this->getMorphClass(), 'work_id' => $this->id]);
            SendAssignments::dispatch($member, $row->id);
        }
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'owner_member_id');
    }

    public function statusGroup(): StatusGroup
    {
        return $this->status->group();
    }

    public function deadline(): ?string
    {
        return $this->due_date;
    }

    public function isLate(): bool
    {
        return $this->deadline() !== null
            && $this->deadline() < LocalClock::today()
            && $this->statusGroup() !== StatusGroup::Done
            && ! $this->isOrphaned();
    }

    public function isOwnedBy(ProductionMember $member): bool
    {
        return $this->owner_member_id === $member->id;
    }

    public function isFor(ProductionMember $member): bool
    {
        return $this->isOwnedBy($member) || in_array($member->id, $this->helperIds(), true);
    }

    /**
     * Only a loose task has them; see App\Models\Task.
     *
     * @return list<int>
     */
    public function helperIds(): array
    {
        return [];
    }

    public function costCents(): int
    {
        return $this->knownCost() ?? 0;
    }

    /** A cue has no such column. */
    private function knownCost(): ?int
    {
        return $this->getAttributes()['cost_cents'] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toWork(ProductionMember $member): array
    {
        return [
            'id' => $this->id,
            'status' => $this->status->value,
            'group' => $this->statusGroup()->value,
            'is_late' => $this->isLate(),
            'is_orphaned' => $this->isOrphaned(),
            'owner_member_id' => $this->owner_member_id,
            'owner' => $this->owner?->display_name,
            'is_mine' => $this->isOwnedBy($member),
            'due_date' => $this->due_date,
            'deadline' => $this->deadline(),
            'note' => $this->note,
            'can_edit' => $member->canEditWork($this),
            'can_progress' => $member->canProgressWork($this),
            // Without the key there is something this member may not know.
            ...($member->canSeeCostOf($this) ? ['cost_cents' => $this->knownCost()] : []),
        ];
    }

    public function memberFor(User $user): ?ProductionMember
    {
        return $this->production->memberFor($user);
    }
}
