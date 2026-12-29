<?php

namespace App\Http\Controllers;

use App\Enums\ItemKind;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\StorageSpot;
use App\Models\User;
use App\Support\InventoryAvailability;
use App\Support\InventoryTransport;
use App\Support\InventoryView;
use App\Support\LabelLayout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The list of what there is, and who looks after it.
 */
class InventoryController extends Controller
{
    /** On one page; the next ones come with 'Meer'. */
    private const PER_PAGE = 60;

    public function show(Request $request, Inventory $inventory): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', Rule::enum(ItemKind::class)],
            'place' => ['nullable', 'integer'],
            'spot' => ['nullable', 'integer'],
            'only' => ['nullable', Rule::in(['free', 'used', 'lent', 'repair', 'borrowed', 'removed'])],
            'item' => ['nullable', 'integer'],
            'pages' => ['nullable', 'integer', 'between:1,100'],
        ]);
        $isManager = $inventory->isManagedBy($user);
        $here = self::here($request, $inventory);
        $only = $filters['only'] ?? null;

        $items = $inventory->items()
            ->with(['place', 'spot', 'photos'])
            ->when($only === 'removed', fn (Builder $query) => $query->whereNotNull('removed_at'), fn (Builder $query) => $query->whereNull('removed_at'))
            ->when($only === 'free', InventoryAvailability::onlyFree())
            ->when($only === 'used', fn (Builder $query) => $query->whereHas('uses', fn (Builder $uses) => $uses->out()))
            ->when($only === 'lent', fn (Builder $query) => $query->whereHas('loans', fn (Builder $loans) => $loans->out()))
            ->when($only === 'repair', fn (Builder $query) => $query->where('broken_quantity', '>', 0))
            ->when($only === 'borrowed', fn (Builder $query) => $query->whereNotNull('lender_name'))
            ->when($filters['q'] ?? null, fn (Builder $query, string $text) => $query->matching($text))
            ->when($filters['kind'] ?? null, fn (Builder $query, string $kind) => $query->where('kind', $kind))
            ->when($filters['place'] ?? null, fn (Builder $query, mixed $id) => $query->where('storage_place_id', (int) $id))
            ->when($filters['spot'] ?? null, fn (Builder $query, mixed $id) => $query->where('storage_spot_id', (int) $id));
        $limit = self::PER_PAGE * (int) ($filters['pages'] ?? 1);
        $total = (clone $items)->count();
        $shown = $items->limit($limit)->get();
        $opened = isset($filters['item'])
            ? $inventory->items()->with(['place', 'spot', 'photos'])->find((int) $filters['item'])
            : null;
        $availability = new InventoryAvailability($opened === null ? $shown : [...$shown, $opened], $here);

        return Inertia::render('inventories/show', [
            'inventory' => InventoryView::head($inventory, $user, $here),
            'items' => $shown->map(fn (InventoryItem $item) => InventoryView::row($item, $availability)),
            'total' => $total,
            'has_items' => $total > 0 || $inventory->items()->exists(),
            'filters' => [
                'q' => $filters['q'] ?? '',
                'kind' => $filters['kind'] ?? null,
                'place' => isset($filters['place']) ? (int) $filters['place'] : null,
                'spot' => isset($filters['spot']) ? (int) $filters['spot'] : null,
                'only' => $only,
                'pages' => (int) ($filters['pages'] ?? 1),
            ],
            // Who has it and whom to call, only when that is what is asked for.
            'loans' => $only !== 'lent' ? [] : InventoryLoan::query()->out()
                ->whereIn('inventory_item_id', $shown->pluck('id'))
                ->orderBy('id')->get()
                ->map(fn (InventoryLoan $loan) => [...InventoryView::loan($loan), 'item_id' => $loan->inventory_item_id]),
            'opened' => $opened === null ? null : InventoryView::detail($opened, $availability, $isManager, $here),
            'places' => InventoryView::placeOptions($inventory),
        ]);
    }

    /** Where the sticker on a box leads. */
    public function spot(Inventory $inventory, StorageSpot $spot): RedirectResponse
    {
        return to_route('inventories.show', [$inventory, 'place' => $spot->storage_place_id, 'spot' => $spot->id]);
    }

    /** Many at once to another place. */
    public function move(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'max:500'],
            'items.*' => ['integer'],
            'storage_place_id' => ['required', 'integer', Rule::exists('storage_places', 'id')->where('inventory_id', $inventory->id)],
            'storage_spot_id' => ['nullable', 'integer', Rule::exists('storage_spots', 'id')->where('storage_place_id', $request->integer('storage_place_id'))],
        ]);
        $inventory->items()->whereKey($data['items'])->get()->each(fn (InventoryItem $item) => $item->update([
            'storage_place_id' => $data['storage_place_id'],
            'storage_spot_id' => $data['storage_spot_id'] ?? null,
        ]));

        return back();
    }

    public function edit(Request $request, Inventory $inventory): Response
    {
        return Inertia::render('inventories/manage', [
            'inventory' => InventoryView::head($inventory, $request->user(), self::here($request, $inventory)),
            'managers' => $inventory->managers()->get()->map(fn (User $user) => $user->only('id', 'name')),
            'people' => $this->people($inventory)->whereNotIn('id', $inventory->managers()->pluck('users.id'))->values(),
            'owner' => $inventory->owner(),
            'formats' => LabelLayout::options($inventory),
            'productions' => $inventory->productions()->get()->map(fn (Production $production) => [
                ...$production->only('slug', 'name'),
                'is_closed' => $production->closed_at !== null,
                'away' => InventoryTransport::outstanding($production),
                'can_unlink' => $production->memberFor($request->user())?->canPlan() === true,
            ]),
        ]);
    }

    public function update(Request $request, Inventory $inventory): RedirectResponse
    {
        $inventory->update($request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'owner_name' => ['nullable', 'required_with:owner_phone,owner_email', 'string', 'max:100'],
            'owner_phone' => ['nullable', 'string', 'max:50'],
            'owner_email' => ['nullable', 'email', 'max:255'],
        ]));

        return back();
    }

    public function addManager(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $request->validate(['user_id' => ['required', 'integer', Rule::in($this->people($inventory)->pluck('id'))]]);
        $inventory->managers()->syncWithoutDetaching([$data['user_id']]);

        return back();
    }

    public function removeManager(Request $request, Inventory $inventory, int $user): RedirectResponse
    {
        if ($inventory->managers()->count() < 2) {
            throw ValidationException::withMessages(['user_id' => __('messages.inventory_last_manager')]);
        }

        $inventory->managers()->detach($user);

        return $user === $request->user()->id && ! $inventory->isManagedBy($request->user())
            ? to_route('home')
            : back();
    }

    /** The production someone works in now, when it uses this inventory. */
    public static function here(Request $request, Inventory $inventory): ?Production
    {
        $production = $inventory->productions()->whereKey($request->session()->get('production_id'))->first();

        return $production?->memberFor($request->user())?->canUseInventory($production) ? $production : null;
    }

    /**
     * With an account, in a production that uses it.
     *
     * @return Collection<int, array{id: int, name: string}>
     */
    private function people(Inventory $inventory): Collection
    {
        return ProductionMember::query()
            ->whereNotNull('user_id')
            ->whereRelation('production', 'inventory_id', $inventory->id)
            ->with('user')
            ->get()
            ->toBase()
            ->unique('user_id')
            ->map(fn (ProductionMember $member) => ['id' => (int) $member->user_id, 'name' => (string) $member->user?->name])
            ->sortBy(fn (array $person) => mb_strtolower($person['name']))
            ->values();
    }
}
