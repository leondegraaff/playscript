<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Enums\AvailabilityStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * An exception. Without a row someone can come, once they have confirmed.
 *
 * @property int $id
 * @property int $candidate_date_id
 * @property int $production_member_id
 * @property AvailabilityStatus $status
 * @property string|null $from_time
 * @property string|null $until_time
 */
#[Fillable(['candidate_date_id', 'production_member_id', 'status', 'from_time', 'until_time'])]
class Availability extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => AvailabilityStatus::class,
            'from_time' => ClockTime::class,
            'until_time' => ClockTime::class,
        ];
    }
}
