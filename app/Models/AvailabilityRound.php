<?php

namespace App\Models;

use App\Support\Group;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $production_id
 * @property string $title
 * @property string $deadline
 * @property Carbon|null $closed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['title', 'deadline', 'closed_at'])]
class AvailabilityRound extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['closed_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return HasMany<AvailabilityRoundGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(AvailabilityRoundGroup::class)->orderBy('id');
    }

    /**
     * @return HasMany<CandidateDate, $this>
     */
    public function dates(): HasMany
    {
        return $this->hasMany(CandidateDate::class)->orderBy('date')->orderBy('start_time')->orderBy('id');
    }

    /**
     * @return HasMany<AvailabilityConfirmation, $this>
     */
    public function confirmations(): HasMany
    {
        return $this->hasMany(AvailabilityConfirmation::class);
    }

    /**
     * @param  list<string>  $keys
     */
    public function setGroups(array $keys): void
    {
        $this->groups()->delete();
        $this->groups()->createMany(array_map(fn (string $key) => Group::fromKey($key)->columns(), $keys));
    }
}
