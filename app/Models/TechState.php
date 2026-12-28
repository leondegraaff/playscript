<?php

namespace App\Models;

use App\Enums\TechKind;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $scene_id
 * @property TechKind $kind
 * @property string $name
 */
#[Unguarded]
class TechState extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => TechKind::class];
    }
}
