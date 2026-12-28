<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Support\MakeupPlanner;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * The make-up before one evening. Without slots nobody has touched the order
 * yet, and the proposal applies; see {@see MakeupPlanner}.
 *
 * @property int $id
 * @property int $event_id
 * @property string $start_time
 * @property int $chairs
 * @property int $min_margin_minutes
 * @property CarbonInterface|null $released_at
 * @property CarbonInterface|null $changed_at
 * @property-read Event $event
 */
#[Fillable(['event_id', 'start_time', 'chairs', 'min_margin_minutes', 'released_at', 'changed_at'])]
class MakeupPlan extends Model
{
    protected $attributes = ['chairs' => 2, 'min_margin_minutes' => 30];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'start_time' => ClockTime::class,
            'chairs' => 'integer',
            'min_margin_minutes' => 'integer',
            'released_at' => 'datetime',
            'changed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return HasMany<MakeupSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(MakeupSlot::class)->orderBy('position')->orderBy('chair');
    }
}
