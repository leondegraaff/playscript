<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A part of the year in which tasks have to be done. Not a stream of work on
 * the timeline; that is App\Models\TimelinePeriod.
 *
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property string|null $start_date
 * @property string|null $end_date
 */
#[Fillable(['name', 'start_date', 'end_date'])]
class TaskPeriod extends Model {}
