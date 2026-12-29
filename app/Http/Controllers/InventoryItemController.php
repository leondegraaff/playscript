<?php

namespace App\Http\Controllers;

use App\Enums\ItemKind;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryPhoto;
use App\Support\InventoryView;
use App\Support\Photos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryItemController extends Controller
{
    private const MAX_PHOTOS = 6;

    /** In centimetres, with at most one digit behind the comma. */
    private const SIDE = ['nullable', 'string', 'regex:/^\d{1,5}([.,]\d)?$/'];

    public function create(Request $request, Inventory $inventory): Response
    {
        return Inertia::render('inventories/item', [
            'inventory' => InventoryView::head($inventory, $request->user(), InventoryController::here($request, $inventory)),
            'places' => InventoryView::placeOptions($inventory),
            'item' => null,
            'place' => $request->integer('place') ?: null,
            'spot' => $request->integer('spot') ?: null,
        ]);
    }

    public function store(Request $request, Inventory $inventory): RedirectResponse
    {
        $data = $this->validated($request, $inventory);
        $request->validate([
            'photos' => ['array', 'max:'.self::MAX_PHOTOS],
            'photos.*' => Photos::RULES,
            'thumbs' => ['array', 'max:'.self::MAX_PHOTOS],
            'thumbs.*' => Photos::RULES,
            'has_next' => ['boolean'],
        ]);

        $item = $inventory->items()->make($data);
        $item->forceFill(['created_by' => $request->user()->id])->save();

        foreach ($request->file('photos', []) as $index => $photo) {
            $this->keep($item, $photo, $request->file("thumbs.{$index}"));
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.inventory_added', ['name' => $item->name])]);

        return $request->boolean('has_next')
            ? to_route('inventories.items.create', [$inventory, ...array_filter(['kind' => $item->kind->value, 'place' => $item->storage_place_id, 'spot' => $item->storage_spot_id])])
            : to_route('inventories.show', [$inventory, 'item' => $item->id]);
    }

    public function edit(Request $request, Inventory $inventory, InventoryItem $item): Response
    {
        return Inertia::render('inventories/item', [
            'inventory' => InventoryView::head($inventory, $request->user(), InventoryController::here($request, $inventory)),
            'places' => InventoryView::placeOptions($inventory),
            'item' => [
                ...$item->only('id', 'name', 'quantity', 'size', 'transport', 'broken_quantity', 'state_note', 'lender_name', 'lender_phone', 'return_by', 'keywords', 'note'),
                'kind' => $item->kind->value,
                ...array_map(fn (?int $side) => $side === null ? '' : InventoryItem::centimetres($side), [
                    'width' => $item->width_mm,
                    'height' => $item->height_mm,
                    'depth' => $item->depth_mm,
                ]),
            ],
            'place' => $item->storage_place_id,
            'spot' => $item->storage_spot_id,
        ]);
    }

    public function update(Request $request, Inventory $inventory, InventoryItem $item): RedirectResponse
    {
        $item->update($this->validated($request, $inventory));

        return to_route('inventories.show', [$inventory, 'item' => $item->id]);
    }

    /** Broken, given back or thrown away. It stays where it was used. */
    public function remove(Request $request, Inventory $inventory, InventoryItem $item): RedirectResponse
    {
        $data = $request->validate(['is_removed' => ['required', 'boolean']]);

        DB::transaction(function () use ($item, $data): void {
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();

            if ($data['is_removed'] && $item->isOut()) {
                throw ValidationException::withMessages(['item' => __('messages.inventory_item_out', ['name' => $item->name])]);
            }

            $item->forceFill(['removed_at' => $data['is_removed'] ? $item->removed_at ?? now() : null])->save();
        });

        return to_route('inventories.show', $inventory);
    }

    public function destroy(Inventory $inventory, InventoryItem $item): RedirectResponse
    {
        DB::transaction(function () use ($item): void {
            InventoryItem::query()->whereKey($item->id)->lockForUpdate()->first();

            if ($item->uses()->exists() || $item->loans()->exists()) {
                throw ValidationException::withMessages(['item' => __('messages.inventory_item_used', ['name' => $item->name])]);
            }

            $item->delete();
        });

        return to_route('inventories.show', $inventory);
    }

    public function photo(Inventory $inventory, InventoryPhoto $photo): StreamedResponse
    {
        return Photos::response($photo->path);
    }

    public function smallPhoto(Inventory $inventory, InventoryPhoto $photo): StreamedResponse
    {
        return Photos::response($photo->small());
    }

    public function storePhoto(Request $request, Inventory $inventory, InventoryItem $item): RedirectResponse
    {
        $request->validate(['photo' => Photos::RULES, 'thumb' => ['nullable', ...array_slice(Photos::RULES, 1)]]);

        if ($item->photos()->count() >= self::MAX_PHOTOS) {
            throw ValidationException::withMessages(['photo' => __('messages.inventory_photos_full', ['count' => self::MAX_PHOTOS])]);
        }

        /** @var UploadedFile $photo */
        $photo = $request->file('photo');
        $this->keep($item, $photo, $request->file('thumb'));

        return back();
    }

    /** This one on the list. */
    public function firstPhoto(Inventory $inventory, InventoryPhoto $photo): RedirectResponse
    {
        $others = $photo->item->photos->where('id', '!=', $photo->id)->values();
        $photo->update(['position' => 0]);
        $others->each(fn (InventoryPhoto $other, int $index) => $other->update(['position' => $index + 1]));

        return back();
    }

    public function destroyPhoto(Inventory $inventory, InventoryPhoto $photo): RedirectResponse
    {
        $photo->delete();

        return back();
    }

    private function keep(InventoryItem $item, UploadedFile $photo, ?UploadedFile $thumb): void
    {
        $folder = "inventories/{$item->inventory_id}";
        $item->photos()->create([
            'path' => $photo->store($folder),
            'thumb_path' => $thumb?->store($folder),
            'position' => (int) $item->photos()->max('position') + 1,
        ]);
    }

    /**
     * Only what is sent changes: a form for clothing has no measures.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, Inventory $inventory): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'kind' => ['required', Rule::enum(ItemKind::class)],
            'quantity' => ['required', 'integer', 'between:1,10000'],
            'width' => self::SIDE,
            'height' => self::SIDE,
            'depth' => self::SIDE,
            'size' => ['nullable', 'string', 'max:50'],
            'transport' => ['nullable', 'string', 'max:255'],
            'storage_place_id' => ['nullable', 'integer', Rule::exists('storage_places', 'id')->where('inventory_id', $inventory->id)],
            'storage_spot_id' => ['nullable', 'integer', Rule::exists('storage_spots', 'id')->where('storage_place_id', $request->integer('storage_place_id'))],
            'broken_quantity' => ['integer', 'min:0', 'lte:quantity'],
            'state_note' => ['nullable', 'string', 'max:255'],
            'lender_name' => ['nullable', 'required_with:lender_phone,return_by', 'string', 'max:100'],
            'lender_phone' => ['nullable', 'string', 'max:50'],
            'return_by' => ['nullable', 'date_format:Y-m-d'],
            'keywords' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        foreach (['width', 'height', 'depth'] as $side) {
            if (array_key_exists($side, $data)) {
                $data["{$side}_mm"] = $data[$side] === null ? null : (int) round((float) str_replace(',', '.', $data[$side]) * 10);
                unset($data[$side]);
            }
        }

        return $data;
    }
}
