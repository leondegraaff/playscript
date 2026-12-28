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
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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
 * @property-read Collection<int, ProductionMember> $helpers
 */
#[Fillable(['department', 'title', 'status', 'owner_member_id', 'due_date', 'cost_cents', 'note', 'created_by'])]
#[UsePolicy(WorkPolicy::class)]
class Task extends Model implements Workable
{
    use IsWork {
        toWork as private toWorkOfAll;
    }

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

    /**
     * They do it together with the owner, who arranges it.
     *
     * @return BelongsToMany<ProductionMember, $this>
     */
    public function helpers(): BelongsToMany
    {
        return $this->belongsToMany(ProductionMember::class, 'task_helpers')->orderBy('display_name');
    }

    /**
     * @return list<int>
     */
    public function helperIds(): array
    {
        return array_values($this->helpers->modelKeys());
    }

    /**
     * @param  list<int>  $ids
     */
    public function setHelpers(array $ids): void
    {
        // Whoever owns it does not help as well.
        $changes = $this->helpers()->sync(array_diff($ids, [$this->owner_member_id]));
        $this->load('helpers');
        WorkAssignment::query()
            ->where(['work_type' => $this->getMorphClass(), 'work_id' => $this->id])
            ->whereIn('production_member_id', $changes['detached'])
            ->where('production_member_id', '!=', $this->owner_member_id ?? 0)
            ->delete();
        $this->helpers->only($changes['attached'])->each($this->tellOf(...));
    }

    /**
     * @return array<string, mixed>
     */
    public function toWork(ProductionMember $member): array
    {
        return [
            ...$this->toWorkOfAll($member),
            'helpers' => $this->helpers->map(fn (ProductionMember $helper) => $helper->only('id', 'display_name'))->values()->all(),
            'can_manage' => $member->canManageWork($this->department),
            'is_helper' => in_array($member->id, $this->helperIds(), true),
        ];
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
