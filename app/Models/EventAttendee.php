<?php

namespace App\Models;

use App\Actions\ReleaseMakeup;
use App\Casts\ClockTime;
use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\DayPart;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Someone at an event, with their own time to be there.
 *
 * @property int $id
 * @property int $event_id
 * @property int $production_member_id
 * @property string $call_time
 * @property AttendeeSource $source
 * @property DayPart|null $part_of_day
 * @property AttendeeResponse $response
 * @property Carbon|null $responded_at
 * @property string|null $cancel_reason
 * @property Carbon|null $cancellation_handled_at
 * @property bool|null $attended
 */
#[Fillable(['production_member_id', 'call_time', 'source', 'part_of_day', 'response', 'responded_at', 'cancel_reason', 'cancellation_handled_at'])]
class EventAttendee extends Model
{
    protected $attributes = ['response' => 'none'];

    /** Who stays away leaves the chair to the next. */
    protected static function booted(): void
    {
        static::updated(function (self $attendee): void {
            if ($attendee->wasChanged('response')) {
                ReleaseMakeup::changed($attendee->event);
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'call_time' => ClockTime::class,
            'source' => AttendeeSource::class,
            'part_of_day' => DayPart::class,
            'response' => AttendeeResponse::class,
            'responded_at' => 'datetime',
            'cancellation_handled_at' => 'datetime',
            'attended' => 'boolean',
        ];
    }

    /**
     * The cancellations this member may see, with their reasons: all for the
     * director, those of the own department for its head.
     *
     * @param  Builder<EventAttendee>  $query
     */
    public function scopeCancelledFor(Builder $query, ProductionMember $viewer): void
    {
        $query->where('response', AttendeeResponse::Cancelled)
            ->whereHas('event', fn (Builder $query) => $query->where('production_id', $viewer->production_id));

        if (! $viewer->role->canPlan()) {
            $query->whereHas('member', fn (Builder $query) => $query
                ->where('department', $viewer->is_department_head ? $viewer->department : null)
                ->whereNotNull('department'));
        }
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'production_member_id');
    }

    public function hasCancelled(): bool
    {
        return $this->response === AttendeeResponse::Cancelled;
    }
}
