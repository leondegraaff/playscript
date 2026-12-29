<?php

use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Models\Inventory;
use App\Models\InventoryUse;
use App\Models\Look;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Support\InventoryTransport;
use App\Support\InventoryView;
use App\Support\LookFiles;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake();
    $this->inventory = Inventory::query()->create(['name' => 'Zolder']);
    $this->make = function (string $name): Production {
        $production = Production::factory()->create(['name' => $name]);
        $production->forceFill(['inventory_id' => $this->inventory->id])->save();

        return $production;
    };
    [$this->spring, $this->youth] = [($this->make)('Voorjaarsstuk'), ($this->make)('Jeugdstuk')];
    $this->director = ProductionMember::factory()->role(MemberRole::Director)->for($this->spring)->create();
    $this->other = ProductionMember::factory()->role(MemberRole::Director)->for($this->youth)->create();
    $this->place = $this->inventory->places()->create(['name' => 'Schuur', 'address' => 'Dijkweg 12', 'contact_name' => 'Henk', 'contact_phone' => '0612345678']);
    $this->chairs = $this->inventory->items()->create(['name' => 'Stoel', 'kind' => 'set', 'quantity' => 12, 'storage_place_id' => $this->place->id, 'lender_name' => 'Ria', 'lender_phone' => '0687654321']);
    $this->prop = Prop::factory()->for($this->spring)->create(['name' => 'Stoel van opa']);
    $this->take = fn (ProductionMember $as, int $quantity = 1, array $data = []) => $this->actingAs($as->user)->post(route('productions.inventory.uses.store', $as->production), ['item_id' => $this->chairs->id, 'quantity' => $quantity, ...$data]);
    $this->find = fn (ProductionMember $as, string $q = 'stoel') => $this->actingAs($as->user)->getJson(route('productions.inventory.search', [$as->production, 'q' => $q]));
});

test('two productions that take more than there is both see it', function () {
    ($this->take)($this->director, 8)->assertSessionHasNoErrors();
    ($this->take)($this->other, 6)->assertSessionHasNoErrors();
    $this->youth->events()->create(['kind' => EventKind::Performance, 'date' => '2027-06-20', 'start_time' => '20:00', 'end_time' => '22:00', 'status' => 'published']);
    // A draft is nobody's business.
    $this->youth->events()->create(['kind' => EventKind::Performance, 'date' => '2027-06-27', 'start_time' => '20:00', 'end_time' => '22:00', 'status' => 'draft']);

    expect(($this->find)($this->director)->json('items.0.usage'))->toBe(['here' => 8, 'free' => -2, 'others' => [['name' => 'Jeugdstuk', 'quantity' => 6, 'until' => '2027-06-20']], 'lent' => []])
        ->and(($this->find)($this->other)->json('items.0.usage'))->toBe(['here' => 6, 'free' => -2, 'others' => [['name' => 'Voorjaarsstuk', 'quantity' => 8, 'until' => null]], 'lent' => []]);
    $this->actingAs($this->director->user)->get(route('productions.show', $this->spring));
    expect($this->get(route('inventories.show', [$this->inventory, 'only' => 'free']))->inertiaProps('items'))->toBe([]);
    ($this->take)($this->director, 13)->assertSessionHasErrors('quantity');
});

test('choosing it again changes the number', function () {
    ($this->take)($this->director, 4);
    ($this->take)($this->director, 5);
    expect(InventoryUse::query()->sole()->quantity)->toBe(5);
});

test('a prop that was looked for is found, and what was further stays', function () {
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id])->assertSessionHasNoErrors();
    expect($this->prop->refresh()->status)->toBe(PropStatus::Found);
    $this->prop->update(['status' => PropStatus::Ready]);
    ($this->take)($this->director, 2, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    expect($this->prop->refresh()->status)->toBe(PropStatus::Ready);
});

test('a head chooses for the own department or in general', function () {
    $head = ProductionMember::factory()->departmentHead(Department::Set)->for($this->spring)->create();
    ($this->take)($head, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id])->assertForbidden();
    $element = $this->spring->setElements()->create(['name' => 'Tafel']);
    ($this->take)($head, 1, ['subject_type' => 'set_element', 'subject_id' => $element->id])->assertSessionHasNoErrors();
    ($this->take)($head, 4)->assertSessionHasNoErrors();
    // Something of another production does not exist here.
    $foreign = Prop::factory()->for($this->youth)->create();
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $foreign->id])->assertNotFound();
});

test('a player sees what it is and where, and not whom to call', function () {
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    $player = ProductionMember::factory()->for($this->spring)->create();
    $page = $this->actingAs($player->user)->get(route('productions.props.index', $this->spring))->assertOk();
    expect($page->inertiaProps('props.0.inventory.0'))->toMatchArray(['name' => 'Stoel', 'place' => 'Schuur', 'url' => null]);
    foreach (['Dijkweg', '0612345678', 'Henk', 'Ria', '0687654321'] as $private) {
        $page->assertDontSee($private);
    }
    ($this->find)($player)->assertNotFound();
    ($this->take)($player)->assertNotFound();
    $this->get(route('productions.inventory.transport', $this->spring))->assertNotFound();
    $this->get(route('productions.inventory.adopt', $this->spring))->assertNotFound();
});

test('only for the subject or for who may collect there is a photo', function () {
    Storage::put('inventories/a.jpg', 'x');
    $this->chairs->photos()->create(['path' => 'inventories/a.jpg']);
    ($this->take)($this->director);
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    [$loose, $used] = InventoryUse::query()->orderBy('id')->get()->all();
    $player = ProductionMember::factory()->for($this->spring)->create();
    $photo = fn (ProductionMember $as, InventoryUse $use) => $this->actingAs($as->user)->get(route('productions.inventory.photo', [$this->spring, $use]))->getStatusCode();
    expect($photo($player, $used))->toBe(200)->and($photo($player, $loose))->toBe(404)
        ->and($photo($this->director, $loose))->toBe(200)->and($photo($this->other, $used))->toBe(404);
});

test('a prop that goes frees what was not collected, and the rest still goes back', function () {
    $second = Prop::factory()->for($this->spring)->create();
    foreach ([$this->prop, $second] as $prop) {
        ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $prop->id]);
    }
    InventoryTransport::tickCollected($second->inventoryUses()->sole(), $this->director->user, true);
    $this->prop->delete();
    $second->delete();
    expect(InventoryUse::query()->sole())->subject_id->toBeNull()->subject_type->toBeNull()
        ->and(InventoryTransport::return($this->spring)[0]['lines'])->toHaveCount(1);
});

test('everything is once on the list and free when it is back', function () {
    $lamp = $this->inventory->items()->create(['name' => 'Lamp', 'kind' => 'prop']);
    ($this->take)($this->director, 4);
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    $this->post(route('productions.inventory.uses.store', $this->spring), ['item_id' => $lamp->id, 'quantity' => 1]);
    $props = $this->get(route('productions.inventory.transport', $this->spring))->assertOk()->inertiaProps();
    // What has no place yet comes last.
    expect(array_map(fn (array $stop) => $stop['place']['name'] ?? null, $props['collect']))->toBe(['Schuur', null])
        ->and($props['collect'][0]['place']['contact_phone'])->toBe('0612345678')
        ->and($props['collect'][0]['lines'])->toHaveCount(2)
        ->and($props['return'])->toBe([]);

    $use = InventoryUse::query()->where('quantity', 4)->sole();
    $tick = fn (string $what, bool $isDone, array $data = []) => $this->put(route("productions.inventory.uses.{$what}", [$this->spring, $use]), ['is_done' => $isDone, ...$data]);
    // Not back before it was away.
    $tick('returned', true);
    expect($use->refresh()->returned_at)->toBeNull();
    $tick('collected', true);
    $tick('returned', true, ['broken_quantity' => 5])->assertSessionHasErrors('broken_quantity');
    $tick('returned', true, ['broken_quantity' => 2, 'state_note' => 'Poot los']);
    // The second click changes nothing.
    $tick('returned', true, ['broken_quantity' => 2, 'state_note' => 'Poot los']);
    expect($use->refresh()->returned_at)->not->toBeNull()
        ->and($this->chairs->refresh())->broken_quantity->toBe(2)->state_note->toBe('Poot los')
        ->and(($this->find)($this->director)->json('items.0.usage.free'))->toBe(9);
    $tick('collected', false);
    expect($use->refresh()->collected_at)->not->toBeNull();
    $tick('returned', false);
    expect(($this->find)($this->director)->json('items.0.usage.free'))->toBe(5);
});

test('what is broken is not free until it is repaired', function () {
    $free = fn () => ($this->find)($this->director)->json('items.0.usage.free');
    $left = fn () => $this->actingAs($this->director->user)->get(route('inventories.show', [$this->inventory, 'only' => 'free']))->inertiaProps('items');
    $this->chairs->update(['quantity' => 6, 'broken_quantity' => 1, 'state_note' => 'Wiebelt']);
    expect($free())->toBe(5);
    ($this->take)($this->director, 5);
    expect($free())->toBe(0)->and($left())->toBe([]);
    // Allowed, and everybody sees that there is one too few.
    ($this->take)($this->director, 6)->assertSessionHasNoErrors();
    expect($free())->toBe(-1);

    // Broken again comes on top, and never more than there are.
    $this->chairs->markBroken(2, 'Poot los');
    expect($this->chairs->refresh())->broken_quantity->toBe(3)->state_note->toBe('Wiebelt; Poot los');
    $this->chairs->markBroken(9, null);
    expect($this->chairs->refresh()->broken_quantity)->toBe(6);

    $this->chairs->update(['broken_quantity' => 0]);
    expect($this->chairs->refresh()->state_note)->toBeNull()->and($free())->toBe(0);
});

test('after closing, only what was collected is still away', function () {
    ($this->take)($this->director, 4);
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    $away = InventoryUse::query()->where('quantity', 1)->sole();
    InventoryTransport::tickCollected($away, $this->director->user, true);
    expect($this->get(route('productions.show', $this->spring))->inertiaProps('inventoryOut'))->toBe(1);
    $this->spring->forceFill(['closed_at' => now()])->save();
    expect(($this->find)($this->other)->json('items.0.usage'))->toBe(['here' => 0, 'free' => 11, 'others' => [['name' => 'Voorjaarsstuk', 'quantity' => 1, 'until' => null]], 'lent' => []]);

    $manager = ProductionMember::factory()->for($this->youth)->create();
    $this->inventory->managers()->attach($manager->user_id);
    $this->actingAs($manager->user)->put(route('inventories.uses.returned', [$this->inventory, $away]), ['is_done' => true])->assertRedirect();
    expect(($this->find)($this->other)->json('items.0.usage.free'))->toBe(12);
});

test('a production leaves the inventory when nothing is chosen any more', function () {
    ($this->take)($this->director, 4);
    $this->delete(route('productions.inventory.destroy', $this->spring))->assertSessionHasErrors('inventory_id');
    $this->delete(route('productions.inventory.uses.destroy', [$this->spring, InventoryUse::query()->sole()]));
    $this->delete(route('productions.inventory.destroy', $this->spring))->assertSessionHasNoErrors();
    expect($this->spring->refresh()->inventory_id)->toBeNull();
});

test('what was made or bought stays with the group', function () {
    Storage::put('productions/x/a.jpg', 'x');
    $this->prop->update(['photo_path' => 'productions/x/a.jpg', 'cost_cents' => 1250, 'note' => 'Bij de kringloop']);
    $element = $this->spring->setElements()->create(['name' => 'Wand']);
    $head = ProductionMember::factory()->departmentHead(Department::Props)->for($this->spring)->create();
    expect(collect($this->actingAs($head->user)->get(route('productions.inventory.adopt', $this->spring))->inertiaProps('things'))->pluck('key')->all())->toBe(["prop:{$this->prop->id}"]);

    $post = fn () => $this->actingAs($this->director->user)->post(route('productions.inventory.adopt.store', $this->spring), ['things' => ["prop:{$this->prop->id}", "set_element:{$element->id}", 'prop:999']]);
    $post()->assertSessionHasNoErrors();
    $post();
    $item = $this->inventory->items()->where('name', 'Stoel van opa')->sole();
    expect($this->inventory->items()->count())->toBe(3)
        ->and($item->note)->toBeNull()
        ->and($item->photos->sole()->path)->not->toBe('productions/x/a.jpg')
        ->and(InventoryTransport::return($this->spring)[0])->place->toBeNull()->lines->toHaveCount(2);
    $this->prop->delete();
    Storage::assertExists($item->photos->sole()->path);
});

test('the lists on paper hold what is still to do, and only for who may collect', function () {
    ($this->take)($this->director, 4);
    $print = fn (string $document) => $this->actingAs($this->director->user)->get(route('productions.print.show', [$this->spring, $document]));
    $print('inventory-collect')->assertOk()->assertSee('Dijkweg 12')->assertSee('0612345678')->assertSee('4 stuks');
    $print('inventory-return')->assertOk()->assertDontSee('Dijkweg 12');
    InventoryTransport::tickCollected(InventoryUse::query()->sole(), $this->director->user, true);
    $print('inventory-collect')->assertDontSee('Dijkweg 12');
    $print('inventory-return')->assertSee('Dijkweg 12');
    $player = ProductionMember::factory()->for($this->spring)->create();
    $this->actingAs($player->user)->get(route('productions.print.show', [$this->spring, 'inventory-collect']))->assertNotFound();
});

test('a prop without a photo of its own is printed with the one from the inventory', function () {
    Storage::put('inventories/a.jpg', 'pixels');
    $this->chairs->photos()->create(['path' => 'inventories/a.jpg']);
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    expect(InventoryView::photoPaths($this->spring, 'prop'))->toBe([$this->prop->id => 'inventories/a.jpg']);
});

test('a sticker leads to its spot and says nothing else', function () {
    $spot = $this->place->spots()->create(['name' => 'Doos 4']);
    $this->actingAs($this->director->user)->get(route('inventories.labels.print', [$this->inventory, 'format' => 'item', 'labels' => "s{$spot->id}:1"]))
        ->assertOk()->assertSee('Doos 4')->assertDontSee('0612345678');
    $player = ProductionMember::factory()->for($this->spring)->create();
    $this->actingAs($player->user)->get(route('inventories.spots.show', [$this->inventory, $spot]))->assertNotFound();
    $this->get(route('inventories.labels.print', [$this->inventory, 'format' => 'item', 'labels' => "s{$spot->id}:1"]))->assertNotFound();
    $elsewhere = Inventory::query()->create(['name' => 'Ander']);
    $elsewhere->managers()->attach($this->director->user_id);
    $this->actingAs($this->director->user)->get(route('inventories.spots.show', [$elsewhere, $spot]))->assertNotFound();
});

test('the clean-up list knows the places', function () {
    expect($this->actingAs($this->director->user)->get(route('productions.cleanup.index', $this->spring))->inertiaProps('places'))->toBe(['Schuur']);
});

test('what is in use elsewhere shows no more than the name', function () {
    ($this->take)($this->director, 1, ['subject_type' => 'prop', 'subject_id' => $this->prop->id]);
    $this->inventory->managers()->attach($this->other->user_id);
    $this->actingAs($this->other->user)->get(route('productions.show', $this->youth));
    $page = $this->get(route('inventories.show', [$this->inventory, 'item' => $this->chairs->id, 'only' => 'used']));
    expect($page->inertiaProps('opened.uses.0'))->toMatchArray(['production' => 'Voorjaarsstuk', 'for' => null, 'is_here' => false]);
    $page->assertDontSee('Stoel van opa');
});

test('a photo of a look never goes along', function () {
    $actor = ProductionMember::factory()->for($this->spring)->create();
    $character = $this->spring->characters()->create(['name' => 'Kapitein', 'kind' => 'supporting', 'position' => 1]);
    $casting = $character->castings()->create(['production_member_id' => $actor->id]);
    $look = Look::query()->firstWhere('casting_id', $casting->id) ?? tap(new Look(['production_id' => $this->spring->id]), fn ($look) => $look->forceFill(['casting_id' => $casting->id])->save());
    $look->photos()->create(['path' => 'productions/x/look.jpg', 'uploaded_by' => $actor->id]);
    Storage::put('productions/x/look.jpg', 'x');
    $coat = $look->items()->create(['name' => 'Jas']);
    $this->actingAs($this->director->user)->post(route('productions.inventory.adopt.store', $this->spring), ['things' => ["look_item:{$coat->id}"]])->assertSessionHasNoErrors();
    $item = $this->inventory->items()->where('name', 'Jas')->sole();
    expect($item->kind->value)->toBe('clothing')->and($item->photos)->toHaveCount(0);

    // The role goes to nobody: the coat still has to go back.
    LookFiles::during($this->spring, fn () => $character->delete());
    expect($item->uses()->sole())->subject_id->toBeNull();
});
