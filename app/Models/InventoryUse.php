<?php

namespace App\Models;

use App\Contracts\Workable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * What a production took from the inventory. The row stays when it is back:
 * that is where it was used.
 *
 * @property int $id
 * @property int $inventory_item_id
 * @property int $production_id
 * @property string|null $subject_type prop, set_element or look_item
 * @property int|null $subject_id
 * @property int $quantity
 * @property Carbon|null $collected_at
 * @property int|null $collected_by
 * @property Carbon|null $returned_at
 * @property int|null $returned_by
 * @property-read InventoryItem $item
 * @property-read Production $production
 * @property-read (Workable&Model)|null $subject
 */
#[Fillable(['inventory_item_id', 'production_id', 'subject_type', 'subject_id', 'quantity', 'collected_at', 'collected_by', 'returned_at', 'returned_by'])]
class InventoryUse extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['collected_at' => 'datetime', 'returned_at' => 'datetime'];
    }

    /**
     * Still with a production. What a production that is over never came to
     * collect is free.
     *
     * @param  Builder<InventoryUse>  $query
     */
    public function scopeOut(Builder $query): void
    {
        $query->whereNull('returned_at')->where(fn (Builder $use) => $use
            ->whereNotNull('collected_at')
            ->orWhereHas('production', fn (Builder $production) => $production->whereNull('closed_at')));
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /** No longer for this. What was collected still has to go back. */
    public function release(): void
    {
        $this->collected_at === null
            ? $this->delete()
            : $this->update(['subject_type' => null, 'subject_id' => null]);
    }
}
