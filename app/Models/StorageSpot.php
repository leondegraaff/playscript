<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A rack, a shelf or a box within a place.
 *
 * @property int $id
 * @property int $storage_place_id
 * @property string $name
 * @property int $position
 * @property-read StoragePlace $place
 */
#[Fillable(['name', 'position'])]
class StorageSpot extends Model
{
    protected static function booted(): void
    {
        static::updated(function (StorageSpot $spot): void {
            if ($spot->wasChanged('name')) {
                InventoryItem::index($spot->items()->getQuery());
            }
        });
    }

    /**
     * @return BelongsTo<StoragePlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(StoragePlace::class, 'storage_place_id');
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
