<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryPhoto;
use App\Models\InventoryUse;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\StoragePlace;
use App\Models\StorageSpot;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What goes to a screen. Everything here is for whoever may collect
 * something, except forWork(): that is for everybody in the production.
 */
class InventoryView
{
    /**
     * On every page: who is looking, and from which production.
     *
     * @return array<string, mixed>
     */
    public static function head(Inventory $inventory, User $user, ?Production $here): array
    {
        return [
            ...$inventory->only('id', 'name'),
            'is_manager' => $inventory->isManagedBy($user),
            'here' => $here?->only('slug', 'name'),
        ];
    }

    /**
     * For a list.
     *
     * @return array<string, mixed>
     */
    public static function row(InventoryItem $item, InventoryAvailability $availability): array
    {
        return [
            ...$item->only('id', 'name', 'quantity', 'broken_quantity', 'return_by'),
            'kind' => $item->kind->value,
            'measures' => $item->measures(),
            'place' => $item->place?->name,
            'spot' => $item->spot?->name,
            // Somebody has to be called first.
            'contact' => $item->place?->contact_name,
            'is_overdue' => $item->isOverdue(),
            'is_removed' => $item->removed_at !== null,
            'photo' => self::photoUrl($item),
            'usage' => $availability->of($item),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function detail(InventoryItem $item, InventoryAvailability $availability, bool $isManager, ?Production $here): array
    {
        $uses = $item->uses()->with('production')->get();
        $loans = $item->loans()->get();
        $out = $uses->filter(fn (InventoryUse $use) => $use->returned_at === null
            && ($use->collected_at !== null || $use->production->closed_at === null));

        return [
            ...self::row($item, $availability),
            ...$item->only('size', 'transport', 'state_note', 'lender_name', 'lender_phone', 'note'),
            'keywords' => $item->keywords === null ? [] : array_values(array_filter(array_map(trim(...), explode(',', $item->keywords)))),
            'photos' => $item->photos->map(fn (InventoryPhoto $photo) => [
                'id' => $photo->id,
                'url' => route('inventories.photos.show', [$item->inventory_id, $photo], false),
            ])->values(),
            'where' => $item->place === null ? null : self::place($item->place),
            'uses' => $out->filter(fn (InventoryUse $use) => $isManager || $use->production_id === $here?->id)
                ->loadMissing('subject')
                ->map(fn (InventoryUse $use) => [
                    'id' => $use->id,
                    'production' => $use->production->name,
                    'is_here' => $use->production_id === $here?->id,
                    // Of another production only the name.
                    'for' => $use->production_id === $here?->id ? self::subjectName($use) : null,
                    'quantity' => $use->quantity,
                    'is_collected' => $use->collected_at !== null,
                ])->values(),
            'loans' => $loans->whereNull('returned_at')->map(self::loan(...))->values(),
            'history' => $uses->toBase()->concat($loans)->whereNotNull('returned_at')->sortByDesc('returned_at')
                ->map(fn (InventoryUse|InventoryLoan $back) => $back instanceof InventoryLoan
                    ? trans()->string('messages.inventory_lent_to', ['name' => $back->borrower_name])
                    : $back->production->name)
                ->unique()->values(),
            'can_delete' => $isManager && $uses->isEmpty() && $loans->isEmpty(),
            'can_remove' => $isManager && $out->isEmpty() && $loans->whereNull('returned_at')->isEmpty(),
        ];
    }

    /**
     * Who has it, with the number.
     *
     * @return array<string, mixed>
     */
    public static function loan(InventoryLoan $loan): array
    {
        return [
            ...$loan->only('id', 'quantity', 'borrower_name', 'borrower_phone'),
            'return_by' => $loan->day(),
            'is_late' => $loan->isLate(),
        ];
    }

    /**
     * With the address and whom to call.
     *
     * @return array<string, mixed>
     */
    public static function place(StoragePlace $place): array
    {
        return $place->only('id', 'name', 'address', 'note', 'contact_name', 'contact_phone', 'contact_note');
    }

    /**
     * To choose from.
     *
     * @return Collection<int, array{id: int, name: string, spots: Collection<int, array{id: int, name: string}>}>
     */
    public static function placeOptions(Inventory $inventory): Collection
    {
        return $inventory->places()->with('spots')->get()->toBase()->map(fn (StoragePlace $place) => [
            ...$place->only('id', 'name'),
            'spots' => $place->spots->toBase()->map(fn (StorageSpot $spot) => $spot->only('id', 'name')),
        ]);
    }

    /**
     * What hangs on props, scenery or looks: the name, the photo and where it
     * is kept. No address and nobody to call.
     *
     * @param  iterable<Workable&Model>  $work  of one kind
     * @return array<int, list<array<string, mixed>>> by the id of the work
     */
    public static function forWork(Production $production, ProductionMember $member, iterable $work): array
    {
        $first = collect($work)->first();

        if ($first === null || $production->inventory_id === null) {
            return [];
        }

        $isOpen = $member->canUseInventory($production);

        /** @var array<int, list<array<string, mixed>>> */
        return $production->inventoryUses()
            ->where('subject_type', $first->getMorphClass())
            ->whereIn('subject_id', collect($work)->pluck('id'))
            ->with(['item.place', 'item.photos'])
            ->get()
            ->groupBy('subject_id')
            ->map(fn (Collection $uses) => array_values($uses->map(fn (InventoryUse $use) => [
                'id' => $use->id,
                'name' => $use->item->name,
                'quantity' => $use->quantity,
                'place' => $use->item->place?->name,
                'photo' => $use->item->photos->isEmpty() ? null : route('productions.inventory.photo', [$production, $use], false).'?'.Photos::tag($use->item->photos[0]->path),
                'is_collected' => $use->collected_at !== null,
                'is_returned' => $use->returned_at !== null,
                'url' => $isOpen ? route('inventories.show', [$use->item->inventory_id, 'item' => $use->inventory_item_id], false) : null,
            ])->all()))
            ->all();
    }

    /** 'Koffer', or nothing when it hangs on nothing. */
    public static function subjectName(InventoryUse $use): ?string
    {
        return $use->subject?->title();
    }

    /**
     * The files of the first photos, for things without one of their own.
     *
     * @return array<int, string> by the id of the thing
     */
    public static function photoPaths(Production $production, string $type): array
    {
        return $production->inventoryUses()
            ->where('subject_type', $type)
            ->with('item.photos')
            ->get()
            ->filter(fn (InventoryUse $use) => $use->item->photos->isNotEmpty())
            ->unique('subject_id')
            ->mapWithKeys(fn (InventoryUse $use) => [(int) $use->subject_id => $use->item->photos[0]->path])
            ->all();
    }

    public static function photoUrl(InventoryItem $item): ?string
    {
        $photo = $item->photos->first();

        return $photo === null ? null : route('inventories.photos.small', [$item->inventory_id, $photo], false);
    }
}
