<?php

namespace App\Models;

use App\Enums\GroupType;
use App\Support\Group;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $availability_round_id
 * @property GroupType $group_type
 * @property string|null $group_id
 */
#[Fillable(['group_type', 'group_id'])]
class AvailabilityRoundGroup extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['group_type' => GroupType::class];
    }

    public function group(): Group
    {
        return new Group($this->group_type, $this->group_id);
    }
}
