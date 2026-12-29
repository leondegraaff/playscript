<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Tasks of a kind that no department has, such as the sale of tickets. It
 * gives no rights.
 *
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property int $position
 */
#[Fillable(['name', 'position'])]
class TaskGroup extends Model {}
