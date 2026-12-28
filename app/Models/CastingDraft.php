<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Where the casting on paper differs from the one that counts. Only for who
 * decides about it: see App\Support\CastingPlan.
 *
 * @property int $id
 * @property int $production_id
 * @property int $character_id
 * @property int|null $generation_id
 * @property int|null $production_member_id
 */
#[Fillable(['character_id', 'generation_id', 'production_member_id'])]
class CastingDraft extends Model {}
