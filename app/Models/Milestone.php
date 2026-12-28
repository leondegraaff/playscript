<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property string $date
 */
#[Fillable(['name', 'date'])]
class Milestone extends Model {}
