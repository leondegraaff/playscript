<?php

use App\Enums\Department;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->inventory = Inventory::query()->create(['name' => 'Zolder']);
    $this->production = Production::factory()->create();
    $this->production->forceFill(['inventory_id' => $this->inventory->id])->save();
    $this->head = ProductionMember::factory()->departmentHead(Department::Props)->for($this->production)->create();
    $this->manager = ProductionMember::factory()->for($this->production)->create();
    $this->inventory->managers()->attach($this->manager->user_id);
    $this->place = $this->inventory->places()->create(['name' => 'Schuur', 'address' => 'Dijkweg 12', 'contact_name' => 'Henk', 'contact_phone' => '0612345678']);
    $this->spot = $this->place->spots()->create(['name' => 'Stelling 1']);
    $this->add = fn (array $data = []) => $this->actingAs($this->head->user)->post(route('inventories.items.store', $this->inventory), ['name' => 'Koffer', 'kind' => 'prop', 'quantity' => 1, ...$data]);
    $this->names = fn (array $query) => collect($this->actingAs($this->head->user)->get(route('inventories.show', [$this->inventory, ...$query]))->assertOk()->inertiaProps('items'))->pluck('name')->all();
});

test('an item is added with its measures, place and photos', function () {
    ($this->add)([
        'width' => '62', 'height' => '42,5', 'depth' => '20',
        'storage_place_id' => $this->place->id, 'storage_spot_id' => $this->spot->id,
        'keywords' => 'reizen, bruin',
        'photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')],
        'thumbs' => [UploadedFile::fake()->image('a.jpg')],
    ])->assertSessionHasNoErrors();
    $item = InventoryItem::query()->sole();
    expect($item->measures())->toBe('62 × 42,5 × 20 cm')->and($item->photos)->toHaveCount(2);

    $page = $this->get(route('inventories.show', [$this->inventory, 'item' => $item->id]))->assertOk();
    expect($page->inertiaProps('opened'))->toMatchArray(['name' => 'Koffer', 'keywords' => ['reizen', 'bruin']])
        ->and($page->inertiaProps('opened.where.contact_phone'))->toBe('0612345678');
    $this->get($page->inertiaProps('items.0.photo'))->assertOk();

    // Not public, and not of another inventory either.
    $other = Inventory::query()->create(['name' => 'Ander']);
    $other->managers()->attach($this->head->user_id);
    $this->get(route('inventories.photos.show', [$other, $item->photos[0]]))->assertNotFound();
    $this->actingAs(ProductionMember::factory()->for($this->production)->create()->user)->get(route('inventories.photos.show', [$this->inventory, $item->photos[0]]))->assertNotFound();
});

test('the next one keeps the kind and the place', function () {
    ($this->add)(['has_next' => true, 'storage_place_id' => $this->place->id, 'storage_spot_id' => $this->spot->id])
        ->assertRedirect(route('inventories.items.create', [$this->inventory, 'kind' => 'prop', 'place' => $this->place->id, 'spot' => $this->spot->id]));
});

test('what cannot be is refused', function (array $data, string $field) {
    ($this->add)($data)->assertSessionHasErrors($field);
})->with([
    [['width' => 'breed'], 'width'],
    [['quantity' => 0], 'quantity'],
    [['quantity' => 6, 'broken_quantity' => 7], 'broken_quantity'],
    [['return_by' => '2027-05-01'], 'lender_name'],
    [['storage_place_id' => 999], 'storage_place_id'],
    [['kind' => 'dier'], 'kind'],
]);

test('a spot of another place is refused', function () {
    $elsewhere = $this->inventory->places()->create(['name' => 'Kelder']);
    ($this->add)(['storage_place_id' => $elsewhere->id, 'storage_spot_id' => $this->spot->id])->assertSessionHasErrors('storage_spot_id');
});

test('searching finds words in any order, without capitals or accents', function () {
    ($this->add)(['name' => 'Café stoel', 'keywords' => 'houten', 'storage_place_id' => $this->place->id]);
    ($this->add)(['name' => 'Telefoon', 'keywords' => '100% echt']);
    expect(($this->names)(['q' => 'stoel cafe']))->toBe(['Café stoel'])
        ->and(($this->names)(['q' => 'HOUTEN']))->toBe(['Café stoel'])
        ->and(($this->names)(['q' => 'schuur']))->toBe(['Café stoel'])
        ->and(($this->names)(['q' => '%']))->toHaveCount(2)
        // Whom to call is nobody's search.
        ->and(($this->names)(['q' => 'henk']))->toBe([]);

    $this->actingAs($this->manager->user)->patch(route('inventories.places.update', [$this->inventory, $this->place]), ['name' => 'Loods', 'spots' => [['id' => $this->spot->id, 'name' => 'Rek']]])->assertSessionHasNoErrors();
    expect(($this->names)(['q' => 'loods']))->toBe(['Café stoel'])->and(($this->names)(['q' => 'schuur']))->toBe([]);
});

test('the filters', function () {
    Carbon::setTestNow('2027-05-02 12:00:00');
    ($this->add)(['name' => 'Lamp', 'broken_quantity' => 1]);
    ($this->add)(['name' => 'Jas', 'kind' => 'clothing', 'size' => '52', 'lender_name' => 'Ria', 'return_by' => '2027-05-01']);
    expect(($this->names)(['only' => 'repair']))->toBe(['Lamp'])
        ->and(($this->names)(['only' => 'borrowed']))->toBe(['Jas'])
        ->and(($this->names)(['kind' => 'clothing']))->toBe(['Jas']);
    expect($this->get(route('inventories.show', $this->inventory))->inertiaProps('items.0'))->toMatchArray(['is_overdue' => true, 'measures' => 'maat 52']);
});

test('many move at once', function () {
    foreach (['A', 'B', 'C'] as $name) {
        ($this->add)(['name' => $name]);
    }
    $ids = InventoryItem::query()->whereIn('name', ['A', 'B'])->pluck('id')->all();
    $this->put(route('inventories.items.move', $this->inventory), ['items' => $ids, 'storage_place_id' => $this->place->id, 'storage_spot_id' => $this->spot->id])->assertSessionHasNoErrors();
    expect(($this->names)(['spot' => $this->spot->id]))->toBe(['A', 'B']);
    $this->get(route('inventories.spots.show', [$this->inventory, $this->spot]))->assertRedirect(route('inventories.show', [$this->inventory, 'place' => $this->place->id, 'spot' => $this->spot->id]));
});

test('only the manager takes things out, and not while they are away', function () {
    ($this->add)();
    $item = InventoryItem::query()->sole();
    $put = fn (bool $isRemoved) => $this->put(route('inventories.items.remove', [$this->inventory, $item]), ['is_removed' => $isRemoved]);
    $put(true)->assertForbidden();
    $use = $item->uses()->create(['production_id' => $this->production->id]);

    $this->actingAs($this->manager->user);
    $put(true)->assertSessionHasErrors('item');
    $this->delete(route('inventories.items.destroy', [$this->inventory, $item]))->assertSessionHasErrors('item');
    $use->update(['collected_at' => now(), 'returned_at' => now()]);
    $put(true)->assertSessionHasNoErrors();
    expect(($this->names)([]))->toBe([])->and(($this->names)(['only' => 'removed']))->toBe(['Koffer']);
    $this->actingAs($this->manager->user);
    $this->delete(route('inventories.items.destroy', [$this->inventory, $item]))->assertSessionHasErrors('item');
    $use->delete();
    $this->delete(route('inventories.items.destroy', [$this->inventory, $item]))->assertSessionHasNoErrors();
    expect(InventoryItem::query()->count())->toBe(0);
});

test('deleting an item or a photo clears the files', function () {
    ($this->add)(['photos' => [UploadedFile::fake()->image('a.jpg')], 'thumbs' => [UploadedFile::fake()->image('a.jpg')]]);
    $item = InventoryItem::query()->sole();
    $this->post(route('inventories.photos.store', [$this->inventory, $item]), ['photo' => UploadedFile::fake()->image('b.jpg')])->assertSessionHasNoErrors();
    [$first, $second] = $item->photos()->get()->all();
    $this->put(route('inventories.photos.first', [$this->inventory, $second]));
    expect($item->photos()->pluck('id')->all())->toBe([$second->id, $first->id]);
    $this->delete(route('inventories.photos.destroy', [$this->inventory, $first]));
    expect(Storage::allFiles())->toHaveCount(1);
    $item->refresh()->delete();
    expect(Storage::allFiles())->toBe([]);
});

test('a place with something in it stays', function () {
    ($this->add)(['storage_place_id' => $this->place->id, 'storage_spot_id' => $this->spot->id]);
    $this->delete(route('inventories.places.destroy', [$this->inventory, $this->place]))->assertForbidden();
    $this->actingAs($this->manager->user)->delete(route('inventories.places.destroy', [$this->inventory, $this->place]))->assertSessionHasErrors('place');
    $this->patch(route('inventories.places.update', [$this->inventory, $this->place]), ['name' => 'Schuur', 'removed' => [$this->spot->id]])->assertSessionHasErrors('spots');
    InventoryItem::query()->sole()->update(['storage_spot_id' => null, 'storage_place_id' => null]);
    $this->delete(route('inventories.places.destroy', [$this->inventory, $this->place]))->assertSessionHasNoErrors();
    expect($this->inventory->places()->count())->toBe(0);
});

test('a thousand items are searched and shown a page at a time', function () {
    $rows = [];
    foreach (range(1, 1000) as $number) {
        $name = $number % 2 === 0 ? "Stoel {$number}" : "Tafel {$number}";
        $rows[] = ['inventory_id' => $this->inventory->id, 'name' => $name, 'kind' => 'set', 'search_text' => InventoryItem::searchable($name)];
    }
    foreach (array_chunk($rows, 100) as $chunk) {
        InventoryItem::query()->insert($chunk);
    }
    $page = $this->actingAs($this->head->user)->get(route('inventories.show', [$this->inventory, 'q' => 'stoel']));
    expect($page->inertiaProps('total'))->toBe(500)->and($page->inertiaProps('items'))->toHaveCount(60);
    expect(($this->names)(['q' => 'STOEL 998']))->toBe(['Stoel 998']);
    expect(($this->names)(['q' => 'stoel', 'pages' => 2]))->toHaveCount(120);
});
