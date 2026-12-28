<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $availability_round_id
 * @property int $production_member_id
 * @property Carbon $confirmed_at
 */
#[Fillable(['availability_round_id', 'production_member_id', 'confirmed_at'])]
class AvailabilityConfirmation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['confirmed_at' => 'datetime'];
    }
}
