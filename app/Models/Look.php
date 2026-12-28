<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * How one player looks in one role. It comes and goes with the casting.
 *
 * @property int $id
 * @property int $production_id
 * @property int $casting_id
 * @property string|null $description
 * @property string|null $makeup_note
 * @property int|null $makeup_minutes null when this look needs no make-up
 * @property-read Production $production
 * @property-read Casting $casting
 */
#[Fillable(['production_id', 'description', 'makeup_note', 'makeup_minutes'])]
class Look extends Model
{
    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<Casting, $this>
     */
    public function casting(): BelongsTo
    {
        return $this->belongsTo(Casting::class);
    }

    /**
     * @return HasMany<LookItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(LookItem::class)->orderBy('id');
    }

    /**
     * @return HasMany<LookPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(LookPhoto::class)->orderBy('id');
    }

    /** 'Marilou A' */
    public function name(): string
    {
        return trim("{$this->casting->character->name} {$this->casting->generation?->letter}");
    }

    public function player(): ProductionMember
    {
        return $this->casting->productionMember;
    }
}
