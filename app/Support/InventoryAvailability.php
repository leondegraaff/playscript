<?php

namespace App\Support;

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryUse;
use App\Models\Production;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * What is free and what is not, calculated in this one place. Of another
 * production it tells the name, the number and the last evening.
 */
class InventoryAvailability
{
    /** @var Collection<int, Models<int, InventoryUse>> by item */
    private readonly Collection $uses;

    /** @var Collection<int, Models<int, InventoryLoan>> by item */
    private readonly Collection $loans;

    /** @var Collection<int, string> the last published performance, by production */
    private readonly Collection $until;

    /**
     * @param  iterable<InventoryItem>  $items
     * @param  Production|null  $here  the one that is looked at from
     */
    public function __construct(iterable $items, private readonly ?Production $here = null)
    {
        /** @var Collection<int, Models<int, InventoryUse>> $uses */
        $uses = InventoryUse::query()->out()
            ->whereIn('inventory_item_id', collect($items)->pluck('id'))
            ->with('production')
            ->orderBy('id')
            ->get()
            ->groupBy('inventory_item_id');
        $this->uses = $uses;
        /** @var Collection<int, Models<int, InventoryLoan>> $loans */
        $loans = InventoryLoan::query()->out()
            ->whereIn('inventory_item_id', collect($items)->pluck('id'))
            ->orderBy('id')
            ->get()
            ->groupBy('inventory_item_id');
        $this->loans = $loans;
        $this->until = Event::query()
            ->whereIn('production_id', $uses->flatten(1)->pluck('production_id')->unique())
            ->where('kind', EventKind::Performance)
            ->where('status', EventStatus::Published)
            ->groupBy('production_id')
            ->select('production_id', DB::raw('max(date) as last_date'))
            ->toBase()
            ->pluck('last_date', 'production_id')
            ->map(fn (string $date) => substr($date, 0, 10));
    }

    /**
     * @return array{here: int, free: int, others: list<array{name: string, quantity: int, until: string|null}>, lent: list<array{name: string, quantity: int, until: string|null, is_late: bool}>}
     */
    public function of(InventoryItem $item): array
    {
        $uses = $this->uses->get($item->id) ?? new Models;
        $loans = $this->loans->get($item->id) ?? new Models;

        return [
            'here' => (int) $uses->where('production_id', $this->here?->id)->sum('quantity'),
            // Below nothing: more was chosen than there is and works.
            'free' => $item->quantity - $item->broken_quantity - (int) $uses->sum('quantity') - (int) $loans->sum('quantity'),
            'others' => array_values($uses->where('production_id', '!=', $this->here?->id)
                ->groupBy('production_id')
                ->map(fn (Collection $rows, int $id) => [
                    'name' => (string) $rows->first()?->production->name,
                    'quantity' => (int) $rows->sum('quantity'),
                    'until' => $this->until->get($id),
                ])->all()),
            'lent' => array_values($loans->map(fn (InventoryLoan $loan) => [
                'name' => $loan->borrower_name,
                'quantity' => $loan->quantity,
                'until' => $loan->day(),
                'is_late' => $loan->isLate(),
            ])->all()),
        ];
    }

    /**
     * Only items of which there is at least one left.
     *
     * @return Closure(Builder<InventoryItem>): void
     */
    public static function onlyFree(): Closure
    {
        return function (Builder $items): void {
            $taken = InventoryUse::query()->out()
                ->whereColumn('inventory_uses.inventory_item_id', 'inventory_items.id')
                ->select(DB::raw('coalesce(sum(inventory_uses.quantity), 0) + inventory_items.broken_quantity + (select coalesce(sum(inventory_loans.quantity), 0) from inventory_loans where inventory_loans.inventory_item_id = inventory_items.id and inventory_loans.returned_at is null)'));
            $items->where('inventory_items.quantity', '>', $taken);
        };
    }
}
