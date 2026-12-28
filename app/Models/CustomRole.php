<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Something to do that only this production has, such as the canteen. It is a
 * group of people and gives no rights.
 *
 * @property int $id
 * @property int $production_id
 * @property string $name
 */
#[Fillable(['name'])]
class CustomRole extends Model
{
    /** Whether someone does it, or asked to and still waits. */
    public function isInUse(): bool
    {
        return RoleAssignment::query()->where('custom_role_id', $this->id)->exists()
            || ApplicationChoice::query()->where('custom_role_id', $this->id)
                ->whereHas('application', fn (Builder $query) => $query->where('status', ApplicationStatus::Open))
                ->exists();
    }
}
