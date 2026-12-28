<?php

namespace App\Models;

use App\Casts\ClockTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A time of a fitting, for one person. Without a member it is free.
 *
 * @property int $id
 * @property int $event_id
 * @property string $start_time
 * @property int|null $production_member_id
 */
#[Fillable(['start_time', 'production_member_id'])]
class EventSlot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['start_time' => ClockTime::class];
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
}
