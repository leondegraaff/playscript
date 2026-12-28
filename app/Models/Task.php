<?php

namespace App\Models;

use App\Concerns\IsWork;
use App\Contracts\Workable;
use App\Enums\Department;
use App\Enums\TaskStatus;
use App\Policies\WorkPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Work that is nowhere else. What comes from the script has its own table and
 * never a copy here.
 *
 * @property int $id
 * @property int $production_id
 * @property Department|null $department
 * @property string $title
 * @property TaskStatus $status
 * @property int|null $owner_member_id
 * @property string|null $due_date
 * @property int|null $cost_cents
 * @property string|null $note
 * @property int|null $created_by
 * @property CarbonInterface|null $done_at
 * @property-read Production $production
 * @property-read ProductionMember|null $owner
 */
#[Fillable(['department', 'title', 'status', 'owner_member_id', 'due_date', 'cost_cents', 'note', 'created_by'])]
#[UsePolicy(WorkPolicy::class)]
class Task extends Model implements Workable
{
    use IsWork;

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => TaskStatus::Todo->value];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['department' => Department::class, 'status' => TaskStatus::class, 'done_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Task $task): void {
            $task->done_at = $task->status === TaskStatus::Done ? $task->done_at ?? now() : null;
        });
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function department(): ?Department
    {
        return $this->department;
    }

    public function isOrphaned(): bool
    {
        return false;
    }

    public function sceneLabel(): ?string
    {
        return null;
    }

    public function title(): string
    {
        return $this->title;
    }
}
