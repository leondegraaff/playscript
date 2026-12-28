<?php

namespace App\Models;

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\ProgressSource;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A stream of work on the timeline, from begin to end.
 *
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property string|null $subtitle
 * @property string $start_date
 * @property string $end_date
 * @property ProgressSource $progress_source
 * @property Department|null $department whose work it follows
 * @property int|null $manual_done
 * @property int|null $manual_total
 * @property string|null $manual_unit
 * @property list<string>|null $event_kinds
 * @property int $position
 */
#[Fillable([
    'name', 'subtitle', 'start_date', 'end_date', 'progress_source', 'department',
    'manual_done', 'manual_total', 'manual_unit', 'event_kinds', 'position',
])]
class TimelinePeriod extends Model
{
    protected $attributes = ['progress_source' => 'none'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['progress_source' => ProgressSource::class, 'department' => Department::class, 'event_kinds' => 'array'];
    }

    /**
     * Whether events of this kind belong to the period.
     */
    public function has(EventKind $kind): bool
    {
        return in_array($kind->value, $this->event_kinds ?? [], true);
    }
}
