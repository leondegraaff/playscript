<?php

namespace App\Http\Controllers;

use App\Actions\AddToInventory;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\SetElement;
use App\Support\InventoryAdoption;
use App\Support\InventoryView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * After the last evening, or before: what stays with the group.
 */
class InventoryAdoptionController extends Controller
{
    public function create(Request $request, Production $production): Response
    {
        return Inertia::render('inventories/adopt', [
            'inventory' => InventoryView::head($production->inventory ?? abort(404), $request->user(), $production),
            'things' => InventoryAdoption::options($production, $this->member($request, $production))
                ->map(fn (Prop|SetElement|LookItem $thing, string $key) => [
                    'key' => $key,
                    'type' => $thing->getMorphClass(),
                    'title' => $thing->title(),
                    'acquire' => $thing->acquire?->value,
                ])
                ->values(),
        ]);
    }

    public function store(Request $request, Production $production, AddToInventory $add): RedirectResponse
    {
        $data = $request->validate(['things' => ['required', 'array', 'max:500'], 'things.*' => ['string', 'max:40']]);
        $things = InventoryAdoption::options($production, $this->member($request, $production))->only($data['things']);
        $count = $add->handle($production, $request->user(), array_values($things->all()));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.inventory_adopted', $count)]);

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
