<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Where things are kept, and who opens the door. The address and the contact
 * only go to whoever may collect something; see App\Support\InventoryView.
 *
 * @property int $id
 * @property int $inventory_id
 * @property string $name
 * @property string|null $address
 * @property string|null $note
 * @property string|null $contact_name
 * @property string|null $contact_phone
 * @property string|null $contact_note
 * @property int $position
 * @property-read Inventory $inventory
 * @property-read Collection<int, StorageSpot> $spots
 */
#[Fillable(['name', 'address', 'note', 'contact_name', 'contact_phone', 'contact_note', 'position'])]
class StoragePlace extends Model
{
    protected static function booted(): void
    {
        static::updated(function (StoragePlace $place): void {
            if ($place->wasChanged('name')) {
                InventoryItem::index($place->items()->getQuery());
            }
        });
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * @return HasMany<StorageSpot, $this>
     */
    public function spots(): HasMany
    {
        return $this->hasMany(StorageSpot::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<InventoryItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(InventoryItem::class);
    }
}
