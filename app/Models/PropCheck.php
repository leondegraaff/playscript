<?php

namespace App\Models;

use App\Enums\CheckRound;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * One tick, for one event and one round. It says nothing about the prop.
 *
 * @property int $id
 * @property int $event_id
 * @property int $prop_id
 * @property int $scene_id
 * @property CheckRound $round
 * @property int|null $checked_by
 */
#[Unguarded]
class PropCheck extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['round' => CheckRound::class, 'checked_at' => 'datetime'];
    }
}
