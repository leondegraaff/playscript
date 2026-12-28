<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Enums\EventKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $availability_round_id
 * @property string $date
 * @property string $start_time
 * @property string $end_time
 * @property EventKind|null $kind
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['date', 'start_time', 'end_time', 'kind'])]
class CandidateDate extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => ClockTime::class,
            'end_time' => ClockTime::class,
            'kind' => EventKind::class,
        ];
    }

    /**
     * @return BelongsTo<AvailabilityRound, $this>
     */
    public function round(): BelongsTo
    {
        return $this->belongsTo(AvailabilityRound::class, 'availability_round_id');
    }

    /**
     * @return HasMany<Availability, $this>
     */
    public function availabilities(): HasMany
    {
        return $this->hasMany(Availability::class);
    }

    public function overlaps(string $date, string $start, string $end): bool
    {
        return $this->date === $date && $this->start_time < $end && $start < $this->end_time;
    }
}
