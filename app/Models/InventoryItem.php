<?php

namespace App\Models;

use App\Enums\ItemKind;
use App\Enums\Language;
use App\Support\LocalClock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Something the group has. Whether it is free is calculated by
 * App\Support\InventoryAvailability.
 *
 * @property int $id
 * @property int $inventory_id
 * @property string $name
 * @property ItemKind $kind
 * @property int $quantity
 * @property int|null $width_mm
 * @property int|null $height_mm
 * @property int|null $depth_mm
 * @property string|null $size
 * @property string|null $transport
 * @property int|null $storage_place_id
 * @property int|null $storage_spot_id
 * @property int $broken_quantity never more than there are
 * @property string|null $state_note
 * @property string|null $lender_name it is borrowed when this is filled in
 * @property string|null $lender_phone
 * @property string|null $return_by
 * @property string|null $keywords
 * @property string|null $note
 * @property string $search_text
 * @property string $code on its label; says nothing about what it is
 * @property Carbon|null $removed_at
 * @property int|null $created_by
 * @property-read Inventory $inventory
 * @property-read StoragePlace|null $place
 * @property-read StorageSpot|null $spot
 * @property-read Collection<int, InventoryPhoto> $photos
 * @property-read Collection<int, InventoryUse> $uses
 * @property-read Collection<int, InventoryLoan> $loans
 */
#[Fillable(['name', 'kind', 'quantity', 'width_mm', 'height_mm', 'depth_mm', 'size', 'transport', 'storage_place_id', 'storage_spot_id', 'broken_quantity', 'state_note', 'lender_name', 'lender_phone', 'return_by', 'keywords', 'note'])]
class InventoryItem extends Model
{
    protected $attributes = ['kind' => 'prop', 'quantity' => 1, 'broken_quantity' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => ItemKind::class, 'removed_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (InventoryItem $item) => $item->code ??= self::newCode());
        static::saving(function (InventoryItem $item): void {
            $item->broken_quantity = min($item->broken_quantity, $item->quantity);
            $item->state_note = $item->broken_quantity === 0 ? null : $item->state_note;
            // A spot says which place it is.
            $spot = $item->storage_spot_id === null ? null : StorageSpot::query()->find($item->storage_spot_id);
            $item->storage_place_id = $spot->storage_place_id ?? $item->storage_place_id;
            $item->search_text = self::searchable(implode(' ', array_filter([
                $item->name,
                $item->keywords,
                StoragePlace::query()->find($item->storage_place_id)?->name,
                $spot?->name,
            ])));
        });
        // One by one, so that the files go too.
        static::deleting(fn (InventoryItem $item) => $item->photos->each(fn (InventoryPhoto $photo) => $photo->delete()));
    }

    /** Without letters and digits that look alike. */
    public static function newCode(): string
    {
        do {
            $code = implode('', array_map(fn () => '23456789ABCDEFGHJKLMNPQRSTUVWXYZ'[random_int(0, 31)], range(1, 8)));
        } while (self::query()->where('code', $code)->exists());

        return $code;
    }

    /** The same on every database: no capitals, accents or wildcards. */
    public static function searchable(string $text): string
    {
        return Str::squish((string) preg_replace('/[%_\\\\]+/', ' ', Str::lower(Str::ascii($text))));
    }

    /**
     * Every word has to be there, in any order.
     *
     * @param  Builder<InventoryItem>  $query
     */
    public function scopeMatching(Builder $query, string $text): void
    {
        foreach (array_filter(explode(' ', self::searchable($text)), fn (string $word) => $word !== '') as $word) {
            $query->where('search_text', 'like', "%{$word}%");
        }
    }

    /**
     * After a place or a spot got another name.
     *
     * @param  Builder<InventoryItem>  $query
     */
    public static function index(Builder $query): void
    {
        $query->get()->each(fn (InventoryItem $item) => $item->save());
    }

    /**
     * @return BelongsTo<Inventory, $this>
     */
    public function inventory(): BelongsTo
    {
        return $this->belongsTo(Inventory::class);
    }

    /**
     * @return BelongsTo<StoragePlace, $this>
     */
    public function place(): BelongsTo
    {
        return $this->belongsTo(StoragePlace::class, 'storage_place_id');
    }

    /**
     * @return BelongsTo<StorageSpot, $this>
     */
    public function spot(): BelongsTo
    {
        return $this->belongsTo(StorageSpot::class, 'storage_spot_id');
    }

    /**
     * The first one is on the list.
     *
     * @return HasMany<InventoryPhoto, $this>
     */
    public function photos(): HasMany
    {
        return $this->hasMany(InventoryPhoto::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<InventoryUse, $this>
     */
    public function uses(): HasMany
    {
        return $this->hasMany(InventoryUse::class)->orderBy('id');
    }

    /**
     * @return HasMany<InventoryLoan, $this>
     */
    public function loans(): HasMany
    {
        return $this->hasMany(InventoryLoan::class)->orderBy('id');
    }

    /** With a production or with somebody else. */
    public function isOut(): bool
    {
        return $this->uses()->out()->exists() || $this->loans()->out()->exists();
    }

    /** Comes on top of what was broken already. */
    public function markBroken(int $count, ?string $note): void
    {
        $this->update([
            'broken_quantity' => $this->broken_quantity + $count,
            'state_note' => Str::limit(implode('; ', array_unique(array_filter([$this->state_note, $note]))), 250) ?: null,
        ]);
    }

    /** Borrowed, and it should have gone back. */
    public function isOverdue(): bool
    {
        return $this->lender_name !== null && $this->return_by !== null && $this->return_by < LocalClock::today();
    }

    /** '95 × 210 × 30 cm', or 'maat 52' for clothing. */
    public function measures(): ?string
    {
        if ($this->kind === ItemKind::Clothing) {
            return $this->size === null ? null : trans()->string('messages.inventory_size', ['size' => $this->size]);
        }

        $sides = [$this->width_mm, $this->height_mm, $this->depth_mm];

        return array_filter($sides, fn (?int $side) => $side !== null) === []
            ? null
            : implode(' × ', array_map(self::centimetres(...), $sides)).' cm';
    }

    /** '12,5' */
    public static function centimetres(?int $millimetres): string
    {
        return $millimetres === null ? '?' : Language::current()->number($millimetres / 10);
    }
}
