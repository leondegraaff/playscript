<?php

namespace App\Models;

use App\Casts\ClockTime;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One player in one chair. When that is follows from those before.
 *
 * @property int $id
 * @property int $makeup_plan_id
 * @property int $production_member_id
 * @property int $look_id
 * @property int $chair
 * @property int $position
 * @property int $duration_minutes
 * @property CarbonInterface|null $done_at
 * @property string|null $told_time
 * @property-read Look $look
 * @property-read ProductionMember $member
 */
#[Fillable(['production_member_id', 'look_id', 'chair', 'position', 'duration_minutes', 'done_at', 'told_time'])]
class MakeupSlot extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chair' => 'integer',
            'position' => 'integer',
            'duration_minutes' => 'integer',
            'done_at' => 'datetime',
            'told_time' => ClockTime::class,
        ];
    }

    /**
     * @return BelongsTo<Look, $this>
     */
    public function look(): BelongsTo
    {
        return $this->belongsTo(Look::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'production_member_id');
    }
}
