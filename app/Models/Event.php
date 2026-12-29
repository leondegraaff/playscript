<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\SlotAssignment;
use App\Support\LocalClock;
use App\Support\Premiere;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $production_id
 * @property EventKind $kind
 * @property string|null $title
 * @property string $date
 * @property string $start_time
 * @property string $end_time
 * @property string|null $location
 * @property string|null $address
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property string|null $message
 * @property EventStatus $status
 * @property Carbon|null $published_at
 * @property Department|null $department
 * @property int|null $helpers_needed
 * @property string|null $signup_deadline
 * @property int|null $slot_minutes
 * @property SlotAssignment|null $slot_assignment
 * @property string|null $bring_along
 * @property Carbon|null $cleanup_shared_at until then the list is there for the director only
 * @property-read Production $production
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'kind', 'title', 'date', 'start_time', 'end_time', 'location', 'address',
    'contact_name', 'contact_phone', 'message', 'status', 'published_at', 'department',
    'helpers_needed', 'signup_deadline', 'slot_minutes', 'slot_assignment', 'bring_along',
])]
class Event extends Model
{
    protected $attributes = ['status' => 'draft'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => EventKind::class,
            'start_time' => ClockTime::class,
            'end_time' => ClockTime::class,
            'status' => EventStatus::class,
            'published_at' => 'datetime',
            'cleanup_shared_at' => 'datetime',
            'department' => Department::class,
            'slot_assignment' => SlotAssignment::class,
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn (Event $event) => Premiere::settle($event->production()->firstOrFail()));
        static::deleted(fn (Event $event) => Premiere::settle($event->production()->firstOrFail()));
    }

    /** Clocked while the whole play is done. */
    public function canBeClocked(): bool
    {
        return $this->kind->isWholePlay() && $this->status === EventStatus::Published;
    }

    /**
     * What this member may know of. A draft exists only for who plans it. Who
     * may sign up for something knows of it too.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeSeenBy(Builder $query, ProductionMember $member): void
    {
        if ($member->canPlan()) {
            return;
        }

        $query->where(function (Builder $query) use ($member): void {
            $query->where(function (Builder $query) use ($member): void {
                $query->where('status', EventStatus::Published);

                if (! $member->isHead()) {
                    $query->where(fn (Builder $query) => $query
                        ->whereHas('attendees', fn (Builder $query) => $query->where('production_member_id', $member->id))
                        ->orWhere(fn (Builder $query) => $query->openTo($member)));
                }
            });

            if ($member->isHead()) {
                $query->orWhere(fn (Builder $query) => $query
                    ->whereIn('department', $member->headOf())
                    ->whereIn('kind', [EventKind::BuildDay, EventKind::Fitting]));
            }
        });
    }

    /**
     * Build days and fittings that ask for a group this member is in.
     *
     * @param  Builder<Event>  $query
     */
    public function scopeOpenTo(Builder $query, ProductionMember $member): void
    {
        $query->whereIn('kind', [EventKind::BuildDay, EventKind::Fitting])
            ->whereHas('groups', fn (Builder $query) => $query->where(function (Builder $query) use ($member): void {
                foreach ($member->groups() as $group) {
                    $query->orWhere(fn (Builder $query) => $query->where($group->columns()));
                }
            }));
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return HasMany<CleanupJob, $this>
     */
    public function cleanupJobs(): HasMany
    {
        return $this->hasMany(CleanupJob::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<EventGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(EventGroup::class)->orderBy('id');
    }

    /**
     * @return HasMany<EventScene, $this>
     */
    public function scenes(): HasMany
    {
        return $this->hasMany(EventScene::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<EventTask, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(EventTask::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<EventSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(EventSlot::class)->orderBy('start_time');
    }

    /**
     * @return HasMany<EventMoment, $this>
     */
    public function moments(): HasMany
    {
        return $this->hasMany(EventMoment::class)->orderBy('time')->orderBy('id');
    }

    /**
     * @return HasMany<EventAttendee, $this>
     */
    public function attendees(): HasMany
    {
        return $this->hasMany(EventAttendee::class)->orderBy('call_time')->orderBy('id');
    }

    public function isPublished(): bool
    {
        return $this->status === EventStatus::Published;
    }

    public function hasStarted(): bool
    {
        return LocalClock::hasPassed($this->date, $this->start_time);
    }

    /** 'Voorstelling 1', 'Scène 4 en 1', 'Hele stuk' or the kind. */
    public function label(): string
    {
        if ($this->title === null && $this->scenes->isNotEmpty()) {
            return __('planning.scenes', ['scenes' => $this->scenes
                ->map(fn (EventScene $scene) => $scene->label())
                ->join(', ', ' '.__('messages.and').' ')]);
        }

        return $this->title ?? __($this->kind->isWholePlay() && $this->kind !== EventKind::Performance
            ? 'planning.whole_play'
            : "planning.kind.{$this->kind->value}");
    }
}
