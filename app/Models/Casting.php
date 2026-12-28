<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $character_id
 * @property int|null $generation_id
 * @property int $production_member_id
 * @property-read Character $character
 * @property-read ProductionMember $productionMember
 * @property-read Generation|null $generation
 * @property-read Look|null $look
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['character_id', 'generation_id', 'production_member_id'])]
class Casting extends Model
{
    protected static function booted(): void
    {
        static::created(fn (Casting $casting) => $casting->look()->create(['production_id' => $casting->character->production_id]));

        // Someone else takes over the role, and what the first still had to arrange.
        static::updated(function (Casting $casting): void {
            if ($casting->wasChanged('production_member_id')) {
                $casting->look?->items()
                    ->where('owner_member_id', $casting->getPrevious()['production_member_id'] ?? null)
                    ->update(['owner_member_id' => $casting->production_member_id]);
            }
        });
    }

    /**
     * @return HasOne<Look, $this>
     */
    public function look(): HasOne
    {
        return $this->hasOne(Look::class);
    }

    /**
     * @return BelongsTo<Character, $this>
     */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /**
     * @return BelongsTo<Generation, $this>
     */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(Generation::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function productionMember(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class);
    }
}
