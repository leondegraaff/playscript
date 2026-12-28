<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $production_member_id
 * @property string $from_date
 * @property string $until_date
 * @property string|null $note
 */
#[Fillable(['from_date', 'until_date', 'note'])]
class Absence extends Model {}
