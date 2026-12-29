<?php

namespace App\Http\Controllers;

use App\Actions\TakeFromInventory;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryUse;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\SetElement;
use App\Support\DepartmentWork;
use App\Support\InventoryAdoption;
use App\Support\InventoryAvailability;
use App\Support\InventoryTransport;
use App\Support\InventoryView;
use App\Support\Photos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What a production chooses, collects and brings back.
 */
class InventoryUseController extends Controller
{
    private const RESULTS = 30;

    public function search(Request $request, Production $production): JsonResponse
    {
        $data = $request->validate(['q' => ['nullable', 'string', 'max:255']]);
        $items = InventoryItem::query()
            ->where('inventory_id', $production->inventory_id)
            ->whereNull('removed_at')
            ->matching($data['q'] ?? '')
            ->with(['place', 'spot', 'photos'])
            ->orderBy('name')->orderBy('id')
            ->limit(self::RESULTS)
            ->get();
        $availability = new InventoryAvailability($items, $production);

        return response()->json(['items' => $items->map(fn (InventoryItem $item) => InventoryView::row($item, $availability))]);
    }

    public function store(Request $request, Production $production, TakeFromInventory $take): RedirectResponse
    {
        $item = InventoryItem::query()
            ->where('inventory_id', $production->inventory_id)
            ->whereNull('removed_at')
            ->findOrFail($request->integer('item_id'));
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', "max:{$item->quantity}"],
            'subject_type' => ['nullable', 'required_with:subject_id', Rule::in(TakeFromInventory::SUBJECTS)],
            'subject_id' => ['nullable', 'required_with:subject_type', 'integer'],
        ]);
        $subject = isset($data['subject_type'])
            ? DepartmentWork::find($production, $data['subject_type'], (int) $data['subject_id']) ?? abort(404)
            : null;

        if ($subject !== null) {
            Gate::authorize('update', $subject);
        }

        $take->handle($production, $item, (int) $data['quantity'], $subject);

        return back();
    }

    public function destroy(Production $production, InventoryUse $inventoryUse): RedirectResponse
    {
        if ($inventoryUse->subject !== null) {
            Gate::authorize('update', $inventoryUse->subject);
        }

        if ($inventoryUse->returned_at === null) {
            $inventoryUse->release();
        }

        return back();
    }

    /** What an item can be for. */
    public function subjects(Request $request, Production $production): JsonResponse
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());

        return response()->json(['subjects' => InventoryAdoption::things($production, $member)
            ->map(fn (Prop|SetElement|LookItem $thing, string $key) => ['key' => $key, 'title' => $thing->title()])
            ->values()]);
    }

    public function transport(Request $request, Production $production): Response
    {
        return Inertia::render('inventories/transport', [
            'inventory' => InventoryView::head($production->inventory ?? abort(404), $request->user(), $production),
            'collect' => InventoryTransport::collect($production),
            'return' => InventoryTransport::return($production),
        ]);
    }

    public function collected(Request $request, Production $production, InventoryUse $inventoryUse): RedirectResponse
    {
        $data = $request->validate(['is_done' => ['required', 'boolean']]);
        InventoryTransport::tickCollected($inventoryUse, $request->user(), (bool) $data['is_done']);

        return back();
    }

    public function returned(Request $request, Production $production, InventoryUse $inventoryUse): RedirectResponse
    {
        return $this->bringBack($request, $inventoryUse);
    }

    /** Also from a production that is over. */
    public function returnedTo(Request $request, Inventory $inventory, InventoryUse $use): RedirectResponse
    {
        return $this->bringBack($request, $use);
    }

    /** For everybody who may see what it is for. */
    public function photo(Request $request, Production $production, InventoryUse $inventoryUse): StreamedResponse
    {
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $subject = $inventoryUse->subject;
        abort_unless($member->canUseInventory($production) || ($subject !== null && $member->canSeeWork($subject)), 404);

        return Photos::response($inventoryUse->item->photos->first()?->path);
    }

    private function bringBack(Request $request, InventoryUse $use): RedirectResponse
    {
        $data = $request->validate([
            'is_done' => ['required', 'boolean'],
            'needs_repair' => ['boolean'],
            'state_note' => ['nullable', 'string', 'max:255'],
        ]);
        InventoryTransport::tickReturned($use, $request->user(), (bool) $data['is_done']);

        if ($data['is_done'] && ($data['needs_repair'] ?? false)) {
            $use->item->update(['needs_repair' => true, 'state_note' => $data['state_note'] ?? null]);
        }

        return back();
    }
}
