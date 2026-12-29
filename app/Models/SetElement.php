<?php

namespace App\Models;

use App\Concerns\ComesFromScript;
use App\Concerns\FromInventory;
use App\Concerns\IsWork;
use App\Contracts\Workable;
use App\Enums\Acquire;
use App\Enums\Department;
use App\Enums\SetElementStatus;
use App\Policies\WorkPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property int|null $owner_member_id
 * @property SetElementStatus $status
 * @property Acquire|null $acquire
 * @property string|null $due_date
 * @property int|null $cost_cents
 * @property string|null $note
 * @property Carbon|null $orphaned_at
 * @property string|null $photo_path
 * @property int $position
 * @property-read Production $production
 * @property-read ProductionMember|null $owner
 */
#[Fillable(['name', 'owner_member_id', 'status', 'acquire', 'due_date', 'cost_cents', 'note', 'position', 'photo_path'])]
#[UsePolicy(WorkPolicy::class)]
class SetElement extends Model implements Workable
{
    use ComesFromScript;
    use FromInventory;
    use IsWork;

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => SetElementStatus::Todo->value];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => SetElementStatus::class, 'acquire' => Acquire::class, 'orphaned_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return HasMany<SetState, $this>
     */
    public function states(): HasMany
    {
        return $this->hasMany(SetState::class);
    }

    public function department(): Department
    {
        return Department::Set;
    }

    public function title(): string
    {
        return $this->name;
    }
}
