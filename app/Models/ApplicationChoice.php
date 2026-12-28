<?php

namespace App\Models;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Support\Job;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing that someone would like to do.
 *
 * @property int $id
 * @property int $application_id
 * @property MemberRole $role
 * @property Department|null $department
 * @property int|null $custom_role_id
 */
#[Fillable(['role', 'department', 'custom_role_id'])]
class ApplicationChoice extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['role' => MemberRole::class, 'department' => Department::class];
    }

    /**
     * @return BelongsTo<Application, $this>
     */
    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function job(): Job
    {
        return new Job($this->role, $this->department, $this->custom_role_id);
    }
}
