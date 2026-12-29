<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\StoragePlace;
use App\Models\StorageSpot;
use App\Support\InventoryAvailability;
use App\Support\InventoryView;
use App\Support\Paper;
use App\Support\QrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class StoragePlaceController extends Controller
{
    public function index(Request $request, Inventory $inventory): Response
    {
        $here = InventoryController::here($request, $inventory);
        $places = $inventory->places()
            ->with('spots')
            ->withCount(['items' => fn ($items) => $items->whereNull('removed_at')])
            ->get();
        $opened = $places->find($request->integer('place'));
        $items = $opened?->items()->whereNull('removed_at')->with(['place', 'spot', 'photos'])->orderBy('name')->get() ?? collect();
        $availability = new InventoryAvailability($items, $here);

        return Inertia::render('inventories/places', [
            'inventory' => InventoryView::head($inventory, $request->user(), $here),
            'places' => $places->map(fn (StoragePlace $place) => [
                ...InventoryView::place($place),
                'spots' => $place->spots->map(fn (StorageSpot $spot) => $spot->only('id', 'name')),
                'count' => (int) $place->getAttribute('items_count'),
            ]),
            'opened' => $opened?->id,
            'items' => $items->map(fn (InventoryItem $item) => [...InventoryView::row($item, $availability), 'spot_id' => $item->storage_spot_id])->values(),
        ]);
    }

    /**
     * One sticker for each spot. The code holds nothing but the address.
     */
    public function stickers(Request $request, Inventory $inventory, StoragePlace $place): HttpResponse
    {
        $isPdf = $request->routeIs('inventories.stickers.pdf');
        $html = view('print.stickers', [
            'owner' => $inventory->name,
            'place' => $place,
            'stickers' => $place->spots->map(fn (StorageSpot $spot) => [
                'name' => $spot->name,
                'code' => QrCode::of(route('inventories.spots.show', [$inventory, $spot])),
            ]),
            'title' => __('print.stickers'),
            'backUrl' => route('inventories.places.index', [$inventory, 'place' => $place->id]),
            'styles' => Paper::styles(),
            'pdfUrl' => $isPdf ? null : route('inventories.stickers.pdf', [$inventory, $place]),
        ])->render();

        return $isPdf ? Paper::download($html, $place->name.' '.__('print.stickers')) : response($html);
    }

    public function store(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $this->validated($request);
        $place = DB::transaction(function () use ($inventory, $data): StoragePlace {
            $inventory->lock();
            $place = $inventory->places()->create([...$data['place'], 'position' => (int) $inventory->places()->max('position') + 1]);
            $this->arrange($place, $data['spots'], []);

            return $place;
        });

        return to_route('inventories.places.index', [$inventory, 'place' => $place->id]);
    }

    public function update(Request $request, Inventory $inventory, StoragePlace $place): RedirectResponse
    {
        $data = $this->validated($request);
        DB::transaction(function () use ($inventory, $place, $data): void {
            $inventory->lock();
            $place->update($data['place']);
            $this->arrange($place, $data['spots'], $data['removed']);
        });

        return back();
    }

    public function destroy(Inventory $inventory, StoragePlace $place): RedirectResponse
    {
        DB::transaction(function () use ($inventory, $place): void {
            $inventory->lock();

            if ($place->items()->whereNull('removed_at')->exists()) {
                throw ValidationException::withMessages(['place' => __('messages.inventory_place_full', ['name' => $place->name])]);
            }

            $place->delete();
        });

        return to_route('inventories.places.index', $inventory);
    }

    /**
     * The spots in the order of the form. One that is not in it and was not
     * taken away on purpose stays: somebody else added it.
     *
     * @param  list<array{id: int|null, name: string}>  $rows
     * @param  list<int>  $removed
     */
    private function arrange(StoragePlace $place, array $rows, array $removed): void
    {
        foreach ($place->spots()->whereKey($removed)->get() as $spot) {
            if ($spot->items()->whereNull('removed_at')->exists()) {
                throw ValidationException::withMessages(['spots' => __('messages.inventory_place_full', ['name' => $spot->name])]);
            }

            $spot->delete();
        }

        foreach ($rows as $position => ['id' => $id, 'name' => $name]) {
            $spot = $id === null ? $place->spots()->make() : $place->spots()->find($id);
            $spot?->fill(compact('name', 'position'))->save();
        }
    }

    /**
     * @return array{place: array<string, mixed>, spots: list<array{id: int|null, name: string}>, removed: list<int>}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:1000'],
            'contact_name' => ['nullable', Rule::requiredIf(filled($request->input('contact_phone')) || filled($request->input('contact_note'))), 'string', 'max:100'],
            'contact_phone' => ['nullable', 'string', 'max:50'],
            'contact_note' => ['nullable', 'string', 'max:255'],
            'spots' => ['array', 'max:200'],
            'spots.*.id' => ['nullable', 'integer'],
            'spots.*.name' => ['required', 'string', 'max:100'],
            'removed' => ['array'],
            'removed.*' => ['integer'],
        ]);

        return [
            'place' => array_diff_key($data, ['spots' => 0, 'removed' => 0]),
            'spots' => array_values(array_map(fn (array $row) => ['id' => isset($row['id']) ? (int) $row['id'] : null, 'name' => $row['name']], $data['spots'] ?? [])),
            'removed' => array_values(array_map(intval(...), $data['removed'] ?? [])),
        ];
    }
}
