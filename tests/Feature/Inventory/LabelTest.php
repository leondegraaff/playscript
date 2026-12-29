<?php

use App\Enums\MemberRole;
use App\Models\Inventory;
use App\Models\InventoryLoan;
use App\Models\InventoryUse;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Support\LabelLayout;

beforeEach(function () {
    $this->travelTo('2027-02-01 12:00');
    $this->inventory = Inventory::query()->create(['name' => 'Zolder', 'owner_name' => 'De Schuifdeur', 'owner_phone' => '06 00 00 00 00']);
    $this->make = function (string $name): Production {
        $production = Production::factory()->create(['name' => $name]);
        $production->forceFill(['inventory_id' => $this->inventory->id])->save();

        return $production;
    };
    [$this->spring, $this->youth] = [($this->make)('Voorjaarsstuk'), ($this->make)('Jeugdstuk')];
    $this->director = ProductionMember::factory()->role(MemberRole::Director)->for($this->spring)->create();
    $this->other = ProductionMember::factory()->role(MemberRole::Director)->for($this->youth)->create();
    $this->manager = ProductionMember::factory()->for($this->youth)->create();
    $this->inventory->managers()->attach($this->manager->user_id);
    $this->place = $this->inventory->places()->create(['name' => 'Schuur', 'contact_phone' => '0612345678', 'contact_name' => 'Henk']);
    $this->spots = $this->inventory->items()->create(['name' => 'Theaterspot', 'kind' => 'equipment', 'quantity' => 6, 'storage_place_id' => $this->place->id]);
    $this->as = fn (ProductionMember $member) => $this->actingAs($member->user);
    $this->scan = fn (array $query = []) => $this->get(route('labels.show', [$this->spots->code, ...$query]))->assertOk();
    $this->take = fn (array $data = []) => $this->post(route('labels.take', $this->spots->code), ['for' => 'production', 'production_id' => $this->spring->id, 'quantity' => 1, ...$data]);
    $this->back = fn (string $key, array $data = []) => $this->put(route('labels.back', $this->spots->code), ['key' => $key, ...$data]);
    $this->free = fn () => ($this->scan)()->inertiaProps('item.usage.free');
});

test('a stranger reads whose it is and nothing else', function () {
    $page = $this->get(route('labels.show', $this->spots->code))->assertOk()->assertDontSee('Theaterspot')->assertDontSee('Zolder')->assertDontSee('Schuur');
    expect($page->inertiaProps('owner'))->toBe(['name' => 'De Schuifdeur', 'phone' => '06 00 00 00 00', 'email' => null]);
    ($this->take)()->assertRedirect(route('login'));

    $player = ProductionMember::factory()->for($this->spring)->create();
    ($this->as)($player);
    ($this->scan)()->assertDontSee('Theaterspot');
    ($this->take)()->assertNotFound();
    ($this->back)('use-1')->assertNotFound();
    $this->post(route('labels.undo', $this->spots->code))->assertNotFound();
    $this->get(route('labels.show', 'AAAAAAAA'))->assertNotFound();
});

test('after logging in the label opens again', function () {
    $this->get(route('labels.show', $this->spots->code));
    expect(session('url.intended'))->toBe(route('labels.show', $this->spots->code));
});

test('taking along is for the production, and putting back frees it', function () {
    ($this->as)($this->director);
    ($this->take)(['quantity' => 2])->assertRedirect(route('labels.show', [$this->spots->code, 'done' => 'taken']));
    $use = InventoryUse::query()->sole();
    expect($use)->production_id->toBe($this->spring->id)->quantity->toBe(2)->collected_by->toBe($this->director->user_id)
        ->and(($this->free)())->toBe(4)
        ->and(($this->scan)(['done' => 'taken'])->inertiaProps('done'))->toBe('taken');

    // Of another production somebody sees it, and only the manager brings it back.
    ($this->as)($this->other);
    expect(($this->scan)()->inertiaProps('out'))->toBe([]);
    ($this->back)("use-{$use->id}")->assertSessionHasErrors('key');
    ($this->take)()->assertSessionHasErrors('production_id');
    ($this->as)($this->manager);
    expect(($this->scan)()->inertiaProps('out.0'))->toMatchArray(['key' => "use-{$use->id}", 'name' => 'Voorjaarsstuk'])
        ->and(($this->scan)()->inertiaProps('productions'))->toBe([]);
    ($this->back)("use-{$use->id}", ['quantity' => 3])->assertSessionHasErrors('quantity');
    ($this->back)("use-{$use->id}")->assertRedirect(route('labels.show', [$this->spots->code, 'done' => 'back']));
    expect(($this->free)())->toBe(6);
    ($this->back)("use-{$use->id}")->assertSessionHasErrors('key');
});

test('what was chosen before goes first', function () {
    $prop = Prop::factory()->for($this->spring)->create();
    ($this->as)($this->director);
    $choose = fn (int $quantity) => $this->post(route('productions.inventory.uses.store', $this->spring), ['item_id' => $this->spots->id, 'quantity' => $quantity, 'subject_type' => 'prop', 'subject_id' => $prop->id])->assertSessionHasNoErrors();
    $choose(4);
    expect(($this->scan)()->inertiaProps('productions.0.waiting'))->toBe(4);
    $rows = fn () => InventoryUse::query()->orderBy('id')->get()->map(fn (InventoryUse $use) => [$use->subject_id, $use->quantity, $use->collected_at !== null])->all();
    ($this->take)(['quantity' => 1]);
    expect($rows())->toBe([[$prop->id, 1, true], [$prop->id, 3, false]]);
    // The number in the production is still the whole number.
    $choose(5);
    expect($rows())->toBe([[$prop->id, 1, true], [$prop->id, 4, false]]);
    ($this->take)(['quantity' => 5]);
    expect($rows())->toBe([[$prop->id, 1, true], [$prop->id, 4, true], [null, 1, true]])->and(($this->free)())->toBe(0);
    $choose(2);
    expect(InventoryUse::query()->where('subject_id', $prop->id)->sum('quantity'))->toEqual(2);
});

test('only a part comes back, some of it broken', function () {
    ($this->as)($this->director);
    ($this->take)(['quantity' => 4]);
    $key = 'use-'.InventoryUse::query()->sole()->id;
    ($this->back)($key, ['quantity' => 2, 'broken_quantity' => 3])->assertSessionHasErrors('broken_quantity');
    ($this->back)($key, ['quantity' => 3, 'broken_quantity' => 1, 'state_note' => 'Geen licht'])->assertSessionHasNoErrors();
    expect(InventoryUse::query()->whereNull('returned_at')->sole()->quantity)->toBe(1)
        ->and($this->spots->refresh())->broken_quantity->toBe(1)->state_note->toBe('Geen licht')
        ->and(($this->free)())->toBe(4);
});

test('a mistake is taken back, unless somebody changed it since', function () {
    ($this->as)($this->director);
    ($this->take)(['for' => 'loan', 'borrower_name' => 'Marieke', 'borrower_phone' => '06 1']);
    $loan = InventoryLoan::query()->sole();
    ($this->back)("loan-{$loan->id}", ['broken_quantity' => 1, 'state_note' => 'Stuk']);
    expect($loan->refresh())->returned_at->not->toBeNull()->borrower_phone->toBeNull();
    $undo = fn () => $this->post(route('labels.undo', $this->spots->code))->assertRedirect(route('labels.show', $this->spots->code));
    $undo();
    expect($loan->refresh())->returned_at->toBeNull()->borrower_phone->toBe('06 1')
        ->and($this->spots->refresh())->broken_quantity->toBe(0)->state_note->toBeNull();
    // Only once.
    $undo();
    expect($loan->refresh()->returned_at)->toBeNull();

    ($this->take)(['quantity' => 2]);
    InventoryUse::query()->sole()->update(['quantity' => 3]);
    $undo();
    expect(InventoryUse::query()->sole()->quantity)->toBe(3);
    InventoryUse::query()->delete();
    ($this->take)(['quantity' => 2]);
    $undo();
    expect(InventoryUse::query()->count())->toBe(0);
});

test('something is lent without a production', function () {
    ($this->as)($this->director);
    $lend = fn (array $data = []) => $this->post(route('inventories.loans.store', [$this->inventory, $this->spots]), ['quantity' => 2, 'borrower_name' => 'Marieke', 'borrower_phone' => '06 00 00 00 03', 'return_by' => '2027-02-10', ...$data]);
    $lend(['borrower_name' => ''])->assertSessionHasErrors('borrower_name');
    $lend(['return_by' => '2027-01-01'])->assertSessionHasErrors('return_by');
    $lend()->assertSessionHasNoErrors();
    $loan = InventoryLoan::query()->sole();
    $list = fn (string $only) => $this->get(route('inventories.show', [$this->inventory, 'only' => $only]))->assertOk();
    expect(($this->scan)()->inertiaProps('item.usage'))->toBe(['here' => 0, 'free' => 4, 'others' => [], 'lent' => [['name' => 'Marieke', 'quantity' => 2, 'until' => '2027-02-10', 'is_late' => false]]])
        ->and($list('lent')->inertiaProps('loans.0'))->toMatchArray(['borrower_phone' => '06 00 00 00 03', 'item_id' => $this->spots->id])
        ->and($list('used')->inertiaProps('items'))->toBe([])
        ->and($list('free')->inertiaProps('items'))->toHaveCount(1);
    $lend(['quantity' => 4]);
    expect($list('free')->inertiaProps('items'))->toBe([]);

    $this->travelTo('2027-02-11 12:00');
    expect($loan->refresh()->isLate())->toBeTrue();
    // A new number, and the day that is over stays.
    $change = fn (array $data) => $this->patch(route('inventories.loans.update', [$this->inventory, $loan]), ['quantity' => 2, 'borrower_name' => 'Marieke', ...$data]);
    $change(['return_by' => '2027-02-10', 'borrower_phone' => '06 9'])->assertSessionHasNoErrors();
    $change(['return_by' => '2027-02-09'])->assertSessionHasErrors('return_by');

    ($this->as)($this->manager);
    $this->put(route('inventories.items.remove', [$this->inventory, $this->spots]), ['is_removed' => true])->assertSessionHasErrors('item');
    $this->put(route('inventories.loans.returned', [$this->inventory, $loan]))->assertSessionHasNoErrors();
    $detail = $this->get(route('inventories.show', [$this->inventory, 'item' => $this->spots->id]));
    expect($detail->inertiaProps('opened.history'))->toBe(['Uitgeleend aan Marieke'])
        ->and($detail->inertiaProps('opened.loans'))->toHaveCount(1);
    $this->delete(route('inventories.items.destroy', [$this->inventory, $this->spots]))->assertSessionHasErrors('item');
});

test('who borrowed something is not for everybody', function () {
    $loan = $this->spots->loans()->create(['borrower_name' => 'Marieke', 'borrower_phone' => '06 3']);
    ($this->as)(ProductionMember::factory()->for($this->spring)->create());
    $this->post(route('inventories.loans.store', [$this->inventory, $this->spots]), ['quantity' => 1, 'borrower_name' => 'Ik'])->assertNotFound();
    $this->put(route('inventories.loans.returned', [$this->inventory, $loan]))->assertNotFound();
    $this->get(route('inventories.labels.index', $this->inventory))->assertNotFound();
    $this->get(route('inventories.labels.print', [$this->inventory, 'format' => 'item']))->assertNotFound();

    $elsewhere = Inventory::query()->create(['name' => 'Ander']);
    $elsewhere->managers()->attach($this->director->user_id);
    ($this->as)($this->director);
    $this->put(route('inventories.loans.returned', [$elsewhere, $loan]))->assertNotFound();
    $this->get(route('inventories.labels.print', [$elsewhere, 'format' => 'item', 'labels' => "i{$this->spots->id}:1"]))->assertOk()->assertDontSee('Theaterspot');
});

test('labels are printed as often as asked, from the first free one on', function () {
    ($this->as)($this->director);
    $jacket = $this->inventory->items()->create(['name' => 'Uniformjas', 'kind' => 'clothing', 'size' => '52']);
    $page = $this->get(route('inventories.labels.index', [$this->inventory, 'items' => "{$this->spots->id},{$jacket->id}"]))->assertOk();
    expect(array_column($page->inertiaProps('lines'), 'quantity'))->toBe([6, 1])->and($page->inertiaProps('formats'))->toHaveCount(3);
    $print = fn (array $query) => $this->get(route('inventories.labels.print', [$this->inventory, ...$query]));
    $html = (string) $print(['format' => 'item', 'labels' => "i{$this->spots->id}:6,i{$jacket->id}:1", 'start' => 7])->assertOk()->assertSee('De Schuifdeur')->getContent();
    expect(substr_count($html, '<article'))->toBe(7)
        ->and(substr_count($html, 'class="leaf"'))->toBe(2)
        ->and($html)->not->toContain('0612345678')->not->toContain('Schuur');
    $print(['format' => 'owner', 'labels' => "i{$jacket->id}:1"])->assertSee('Eigendom van')->assertSee('06 00 00 00 00');
    $print(['format' => 'item'])->assertOk()->assertSee('90 × 44 mm');
    $print(['format' => 'item', 'labels' => "i{$jacket->id}:9999"])->assertStatus(422);
    $print(['format' => 'item', 'labels' => 'x'])->assertSessionHasErrors('labels');
    $print(['format' => '99'])->assertNotFound();
});

test('a manager adds the labels that the group has', function () {
    $sheet = ['name' => 'Onze vellen', 'style' => 'item', 'is_roll' => '0', 'width' => '63,5', 'height' => '38.1', 'page_width' => '210', 'page_height' => '297', 'columns' => '3', 'rows' => '7', 'top' => '15,15', 'left' => '7,25', 'gap_x' => '2,5', 'gap_y' => '0', 'shift_x' => '-1', 'shift_y' => '0,5'];
    ($this->as)($this->director);
    $this->post(route('inventories.label-formats.store', $this->inventory), $sheet)->assertForbidden();
    ($this->as)($this->manager);
    $this->post(route('inventories.label-formats.store', $this->inventory), [...$sheet, 'columns' => '4'])->assertSessionHasErrors('columns');
    $this->post(route('inventories.label-formats.store', $this->inventory), [...$sheet, 'style' => 'owner'])->assertSessionHasErrors(['width', 'height']);
    $this->post(route('inventories.label-formats.store', $this->inventory), $sheet)->assertSessionHasNoErrors();
    $format = $this->inventory->labelFormats()->sole();
    $layout = $format->toLayout();
    expect($layout->perPage())->toBe(21)
        ->and($layout->position(4))->toBe([72.25, 53.75])
        ->and($layout->codeSize())->toBeGreaterThan(LabelLayout::READABLE);

    $this->patch(route('inventories.label-formats.update', [$this->inventory, $format]), ['name' => 'Printer', 'style' => 'item', 'is_roll' => '1', 'width' => '40', 'height' => '12'])->assertSessionHasNoErrors();
    $page = $this->get(route('inventories.edit', $this->inventory));
    expect($page->inertiaProps('formats.3'))->toMatchArray(['name' => 'Printer', 'is_roll' => true, 'is_readable' => false]);
    $html = (string) $this->get(route('inventories.labels.print', [$this->inventory, 'format' => $format->id, 'labels' => "i{$this->spots->id}:3"]))->assertOk()->getContent();
    expect(substr_count($html, 'class="leaf"'))->toBe(3)->and($html)->toContain('size: 40mm 12mm');

    $elsewhere = Inventory::query()->create(['name' => 'Ander']);
    $elsewhere->managers()->attach($this->manager->user_id);
    $this->delete(route('inventories.label-formats.destroy', [$elsewhere, $format]))->assertNotFound();
    $this->get(route('inventories.labels.print', [$elsewhere, 'format' => $format->id]))->assertNotFound();
    $this->delete(route('inventories.label-formats.destroy', [$this->inventory, $format]))->assertRedirect();
    expect($this->inventory->labelFormats()->count())->toBe(0);
});

test('the manager says what is on a label', function () {
    ($this->as)($this->manager);
    $this->patch(route('inventories.update', $this->inventory), ['owner_name' => 'Wij', 'owner_phone' => '', 'owner_email' => 'wij@voorbeeld.nl'])->assertSessionHasNoErrors();
    expect($this->inventory->refresh())->name->toBe('Zolder')->owner()->toBe(['name' => 'Wij', 'phone' => null, 'email' => 'wij@voorbeeld.nl']);
    $this->patch(route('inventories.update', $this->inventory), ['owner_phone' => '06'])->assertSessionHasErrors('owner_name');
});
