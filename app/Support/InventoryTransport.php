<?php

namespace App\Support;

use App\Models\InventoryUse;
use App\Models\Production;
use App\Models\StoragePlace;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * What a production collects and brings back, by place and there by spot.
 *
 * @phpstan-type Stop array{place: array<string, mixed>|null, lines: list<array<string, mixed>>}
 */
class InventoryTransport
{
    /**
     * Everything that was chosen and is not back yet.
     *
     * @return list<Stop>
     */
    public static function collect(Production $production): array
    {
        return self::stops($production->inventoryUses()->out()->with(self::WITH)->get(), 'collected_at');
    }

    /**
     * Everything that was collected, also what is back, so that a wrong tick
     * can go.
     *
     * @return list<Stop>
     */
    public static function return(Production $production): array
    {
        return self::stops($production->inventoryUses()->whereNotNull('collected_at')->with(self::WITH)->get(), 'returned_at');
    }

    public static function tickCollected(InventoryUse $use, User $by, bool $isDone): void
    {
        // Two who tick at once make one tick, and what is back was collected.
        InventoryUse::query()->whereKey($use->id)->whereNull('returned_at')
            ->when($isDone, fn ($query) => $query->whereNull('collected_at'))
            ->update(['collected_at' => $isDone ? now() : null, 'collected_by' => $isDone ? $by->id : null]);
    }

    public static function tickReturned(InventoryUse $use, User $by, bool $isDone): void
    {
        InventoryUse::query()->whereKey($use->id)->whereNotNull('collected_at')
            ->when($isDone, fn ($query) => $query->whereNull('returned_at'))
            ->update(['returned_at' => $isDone ? now() : null, 'returned_by' => $isDone ? $by->id : null]);
    }

    /** What is still away when the production closes. */
    public static function outstanding(Production $production): int
    {
        return $production->inventoryUses()->whereNull('returned_at')->whereNotNull('collected_at')->count();
    }

    /**
     * The small photos, for on paper.
     *
     * @return array<int, string|null> by item
     */
    public static function photos(Production $production): array
    {
        return $production->inventoryUses()->with('item.photos')->get()
            ->mapWithKeys(fn (InventoryUse $use) => [$use->inventory_item_id => $use->item->photos->first()?->small()])
            ->all();
    }

    private const WITH = ['item.place', 'item.spot', 'item.photos', 'subject'];

    /**
     * @param  Collection<int, InventoryUse>  $uses
     * @return list<Stop>
     */
    private static function stops(Collection $uses, string $done): array
    {
        return array_values($uses
            ->sortBy(fn (InventoryUse $use) => [
                $use->item->place === null ? 1 : 0,
                $use->item->place->position ?? 0,
                $use->item->storage_place_id ?? 0,
                $use->item->spot === null ? 1 : 0,
                $use->item->spot->position ?? 0,
                mb_strtolower($use->item->name),
                $use->id,
            ])
            ->groupBy(fn (InventoryUse $use) => $use->item->storage_place_id ?? 0)
            ->map(function (Collection $here) use ($done): array {
                $place = $here->first()?->item->place;

                return [
                    'place' => $place instanceof StoragePlace ? InventoryView::place($place) : null,
                    'lines' => array_values($here->map(fn (InventoryUse $use) => [
                        ...$use->only('id', 'quantity'),
                        'item_id' => $use->inventory_item_id,
                        'name' => $use->item->name,
                        'for' => InventoryView::subjectName($use),
                        'measures' => $use->item->measures(),
                        'transport' => $use->item->transport,
                        'spot' => $use->item->spot?->name,
                        'photo' => InventoryView::photoUrl($use->item),
                        'is_done' => $use->getAttribute($done) !== null,
                    ])->all()),
                ];
            })
            ->all());
    }
}
