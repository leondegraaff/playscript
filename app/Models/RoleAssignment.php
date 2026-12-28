<?php

namespace App\Models;

use App\Enums\Department;
use App\Enums\MemberRole;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing a member does in the production. Someone may do several.
 *
 * @property int $id
 * @property int $production_member_id
 * @property MemberRole $role
 * @property Department|null $department only with the role 'department'
 * @property int|null $custom_role_id only with the role 'custom'
 * @property-read CustomRole|null $customRole
 * @property bool $is_head
 */
#[Fillable(['role', 'department', 'custom_role_id', 'is_head'])]
class RoleAssignment extends Model
{
    /**
     * @var array<string, mixed>
     */
    protected $attributes = ['is_head' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => MemberRole::class, 'department' => Department::class, 'is_head' => 'boolean'];
    }

    /**
     * @return BelongsTo<CustomRole, $this>
     */
    public function customRole(): BelongsTo
    {
        return $this->belongsTo(CustomRole::class);
    }
}
