<?php

namespace App\Models;

use App\Support\Photos;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $inventory_item_id
 * @property string $path
 * @property string|null $thumb_path for the list; without one the photo itself
 * @property int $position
 * @property-read InventoryItem $item
 */
#[Fillable(['path', 'thumb_path', 'position'])]
class InventoryPhoto extends Model
{
    protected static function booted(): void
    {
        static::deleted(function (InventoryPhoto $photo): void {
            Photos::delete($photo->path);
            Photos::delete($photo->thumb_path);
        });
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    public function small(): string
    {
        return $this->thumb_path ?? $this->path;
    }
}
