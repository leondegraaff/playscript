<?php

namespace App\Models;

use App\Support\LocalClock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What somebody borrows from the group, outside of any production. The row
 * stays when it is back, without the phone number.
 *
 * @property int $id
 * @property int $inventory_item_id
 * @property int $quantity
 * @property string $borrower_name
 * @property string|null $borrower_phone
 * @property string|null $return_by
 * @property int|null $lent_by
 * @property Carbon|null $returned_at
 * @property int|null $returned_by
 * @property-read InventoryItem $item
 */
#[Fillable(['inventory_item_id', 'quantity', 'borrower_name', 'borrower_phone', 'return_by', 'lent_by', 'returned_at', 'returned_by'])]
class InventoryLoan extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['returned_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (InventoryLoan $loan): void {
            if ($loan->returned_at !== null) {
                $loan->borrower_phone = null;
            }
        });
    }

    /**
     * Not back yet.
     *
     * @param  Builder<InventoryLoan>  $query
     */
    public function scopeOut(Builder $query): void
    {
        $query->whereNull('returned_at');
    }

    /**
     * @return BelongsTo<InventoryItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'inventory_item_id');
    }

    /** As a day, whatever the database makes of it. */
    public function day(): ?string
    {
        return $this->return_by === null ? null : substr($this->return_by, 0, 10);
    }

    public function isLate(): bool
    {
        return $this->returned_at === null && $this->day() !== null && $this->day() < LocalClock::today();
    }
}
