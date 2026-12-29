<?php

namespace App\Models;

use App\Concerns\FromInventory;
use App\Concerns\IsWork;
use App\Contracts\Workable;
use App\Enums\Acquire;
use App\Enums\Department;
use App\Enums\LookItemStatus;
use App\Policies\WorkPolicy;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing that belongs to a look: a dress, a wig, shoes.
 *
 * @property int $id
 * @property int $look_id
 * @property string $name
 * @property Acquire|null $acquire
 * @property int|null $owner_member_id
 * @property LookItemStatus $status
 * @property string|null $due_date
 * @property int|null $cost_cents
 * @property string|null $note
 * @property-read Look $look
 * @property-read ProductionMember|null $owner
 */
#[Fillable(['name', 'acquire', 'owner_member_id', 'status', 'due_date', 'cost_cents', 'note'])]
#[UsePolicy(WorkPolicy::class)]
class LookItem extends Model implements Workable
{
    use FromInventory;
    use IsWork;

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => LookItemStatus::ToFind->value];

    protected static function booted(): void
    {
        // What someone brings along is theirs to arrange, unless it says otherwise.
        static::saving(function (LookItem $item): void {
            if ($item->acquire === Acquire::Bring && $item->isDirty('acquire')) {
                $item->owner_member_id ??= $item->look->casting->production_member_id;
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['status' => LookItemStatus::class, 'acquire' => Acquire::class];
    }

    /**
     * @return BelongsTo<Look, $this>
     */
    public function look(): BelongsTo
    {
        return $this->belongsTo(Look::class);
    }

    public function department(): Department
    {
        return Department::Wardrobe;
    }

    /** It is not in the script, so it cannot fall out of it. */
    public function isOrphaned(): bool
    {
        return false;
    }

    public function sceneLabel(): ?string
    {
        return null;
    }

    public function memberFor(User $user): ?ProductionMember
    {
        return $this->look->production->memberFor($user);
    }

    public function title(): string
    {
        return "{$this->name} · {$this->look->name()}";
    }
}
