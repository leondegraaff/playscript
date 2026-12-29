<?php

namespace App\Models;

use App\Concerns\ComesFromScript;
use App\Concerns\FromInventory;
use App\Concerns\IsWork;
use App\Concerns\UsedByIdeas;
use App\Contracts\Workable;
use App\Enums\Acquire;
use App\Enums\Department;
use App\Enums\PropStatus;
use App\Policies\WorkPolicy;
use Database\Factories\PropFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Where it is used and by whom follows from the annotations.
 *
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property string|null $location
 * @property int|null $owner_member_id
 * @property PropStatus $status
 * @property Acquire|null $acquire
 * @property string|null $due_date
 * @property int|null $cost_cents
 * @property string|null $note
 * @property string|null $photo_path
 * @property Carbon|null $orphaned_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Production $production
 * @property-read ProductionMember|null $owner
 */
#[Fillable(['name', 'location', 'owner_member_id', 'status', 'acquire', 'due_date', 'cost_cents', 'note', 'photo_path'])]
#[UsePolicy(WorkPolicy::class)]
class Prop extends Model implements Workable
{
    use ComesFromScript;
    use FromInventory;

    /** @use HasFactory<PropFactory> */
    use HasFactory;

    use IsWork;
    use UsedByIdeas;

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => PropStatus::ToFind->value];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => PropStatus::class, 'acquire' => Acquire::class, 'orphaned_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public function department(): Department
    {
        return Department::Props;
    }

    public function title(): string
    {
        return $this->name;
    }
}
