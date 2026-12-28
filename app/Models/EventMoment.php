<?php

namespace App\Models;

use App\Casts\ClockTime;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A moment of the evening that belongs to no group, such as the interval.
 *
 * @property int $id
 * @property int $event_id
 * @property string $time
 * @property string $title
 * @property string|null $note
 */
#[Fillable(['time', 'title', 'note'])]
class EventMoment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['time' => ClockTime::class];
    }
}
