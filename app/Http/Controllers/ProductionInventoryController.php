<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\Production;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Which inventory a production uses, and starting one.
 */
class ProductionInventoryController extends Controller
{
    public function show(Request $request, Production $production): Response|RedirectResponse
    {
        if ($production->inventory_id !== null) {
            return to_route('inventories.show', $production->inventory_id);
        }

        $production->closed_at === null || abort(404);

        return Inertia::render('inventories/start', [
            'inventories' => Inventory::for($request->user())->map->only('id', 'name'),
            'productions' => $this->own($request->user())->map->only('id', 'slug', 'name'),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $own = $this->own($request->user());
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'productions' => ['array'],
            'productions.*' => ['integer', Rule::in($own->pluck('id'))],
        ]);

        $inventory = DB::transaction(function () use ($request, $production, $data): Inventory {
            $production->lock();
            abort_if($production->refresh()->inventory_id !== null, 409);
            $inventory = Inventory::query()->create(['name' => $data['name']]);
            $inventory->managers()->attach($request->user());
            Production::query()
                ->whereKey([$production->id, ...array_map(intval(...), $data['productions'] ?? [])])
                ->whereNull('inventory_id')
                ->update(['inventory_id' => $inventory->id]);

            return $inventory;
        });

        return to_route('inventories.show', $inventory);
    }

    /** Another one, or one for the first time. */
    public function update(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate(['inventory_id' => ['required', 'integer', Rule::in(Inventory::for($request->user())->modelKeys())]]);
        $this->change($production, (int) $data['inventory_id']);

        return to_route('inventories.show', $data['inventory_id']);
    }

    public function destroy(Production $production): RedirectResponse
    {
        $this->change($production, null);

        return to_route('productions.show', $production);
    }

    private function change(Production $production, ?int $inventoryId): void
    {
        DB::transaction(function () use ($production, $inventoryId): void {
            $production->lock();

            if ($production->refresh()->inventory_id !== $inventoryId && $production->inventoryUses()->out()->exists()) {
                throw ValidationException::withMessages(['inventory_id' => __('messages.inventory_in_use')]);
            }

            $production->forceFill(['inventory_id' => $inventoryId])->save();
        });
    }

    /**
     * Where someone is the director, still running and without an inventory.
     *
     * @return Collection<int, Production>
     */
    private function own(User $user): Collection
    {
        return Production::query()
            ->whereNull('inventory_id')
            ->whereNull('closed_at')
            ->whereRelation('members', 'user_id', $user->id)
            ->orderBy('name')
            ->get()
            ->filter(fn (Production $production) => $production->memberFor($user)?->canPlan() === true)
            ->values()
            ->toBase();
    }
}
