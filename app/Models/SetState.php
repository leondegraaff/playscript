<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * Only where it is written down. Without a row the previous scene counts;
 * see App\Support\ChangeoverCalculator.
 *
 * @property int $id
 * @property int $set_element_id
 * @property int $scene_id
 * @property string $state
 * @property string|null $changed_by
 * @property int|null $change_seconds how long it takes to get it there
 */
#[Unguarded]
class SetState extends Model {}
