<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Inventory;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;

beforeEach(function () {
    $this->production = Production::factory()->create(['name' => 'Voorjaarsstuk']);
    $this->person = fn (MemberRole $role = MemberRole::Actor, ?Department $head = null, ?Production $in = null) => ($head ? ProductionMember::factory()->departmentHead($head) : ProductionMember::factory()->role($role))->for($in ?? $this->production)->create();
    $this->director = ($this->person)(MemberRole::Director);
    $this->start = fn (array $data = []) => $this->actingAs($this->director->user)->post(route('productions.inventory.store', $this->production), ['name' => 'Onze zolder', ...$data]);
});

test('a director starts one for the productions that take part', function () {
    $own = Production::factory()->create();
    ProductionMember::factory()->role(MemberRole::Admin)->for($own)->create(['user_id' => $this->director->user_id]);
    $foreign = Production::factory()->create();
    ProductionMember::factory()->for($foreign)->create(['user_id' => $this->director->user_id]);

    $this->actingAs($this->director->user)->get(route('productions.inventory.show', $this->production))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('inventories/start')->has('productions', 2)->has('inventories', 0));
    ($this->start)(['productions' => [$foreign->id]])->assertSessionHasErrors('productions.0');
    ($this->start)(['productions' => [$own->id]])->assertRedirect();

    $inventory = Inventory::query()->sole();
    expect($inventory->managers->modelKeys())->toBe([$this->director->user_id])
        ->and($own->refresh()->inventory_id)->toBe($inventory->id)
        ->and($foreign->refresh()->inventory_id)->toBeNull();
    // Not a second time.
    ($this->start)()->assertConflict();
});

test('players and other departments do not start one, and a closed production does not either', function () {
    foreach ([($this->person)(), ($this->person)(head: Department::Props)] as $member) {
        $this->actingAs($member->user)->post(route('productions.inventory.store', $this->production), ['name' => 'X'])->assertForbidden();
    }
    $this->production->forceFill(['closed_at' => now()])->save();
    ($this->start)()->assertForbidden();
    expect(Inventory::query()->count())->toBe(0);
});

test('another group on the same server never learns that there is one', function () {
    ($this->start)();
    $inventory = Inventory::query()->sole();
    $other = User::factory()->create(['can_create_productions' => true]);

    $this->actingAs($other)->get(route('inventories.show', $inventory))->assertNotFound();
    $this->get(route('inventories.edit', $inventory))->assertNotFound();
    $this->get(route('inventories.places.index', $inventory))->assertNotFound();
    $this->post(route('inventories.items.store', $inventory), ['name' => 'X'])->assertNotFound();
    $this->get(route('productions.index'))->assertInertia(fn ($page) => $page->has('inventories', 0));
    $this->get(route('productions.create'))->assertInertia(fn ($page) => $page->has('inventories', 0));
    $this->post(route('productions.store'), ['name' => 'Ander stuk', 'inventory_id' => $inventory->id])->assertSessionHasErrors('inventory_id');
    $this->post(route('productions.store'), ['name' => 'Ander stuk'])->assertRedirect();

    $theirs = Production::query()->where('name', 'Ander stuk')->sole();
    expect($theirs->inventory_id)->toBeNull();
    $this->get(route('productions.inventory.show', $theirs))->assertInertia(fn ($page) => $page->has('inventories', 0));
    $this->put(route('productions.inventory.update', $theirs), ['inventory_id' => $inventory->id])->assertSessionHasErrors('inventory_id');
    // They start their own.
    $this->post(route('productions.inventory.store', $theirs), ['name' => 'Hun schuur'])->assertRedirect();
    expect(Inventory::query()->count())->toBe(2);
});

test('a next production uses it at once, and with two there is a choice', function () {
    ($this->start)();
    $inventory = Inventory::query()->sole();
    $user = $this->director->user;
    $user->forceFill(['can_create_productions' => true])->save();
    $this->post(route('productions.store'), ['name' => 'Tweede'])->assertRedirect();
    expect(Production::query()->where('name', 'Tweede')->sole()->inventory_id)->toBe($inventory->id);

    $second = Inventory::query()->create(['name' => 'Kelder']);
    $second->managers()->attach($user);
    $this->post(route('productions.store'), ['name' => 'Derde'])->assertRedirect();
    $this->post(route('productions.store'), ['name' => 'Vierde', 'inventory_id' => $second->id])->assertRedirect();
    expect(Production::query()->where('name', 'Derde')->sole()->inventory_id)->toBeNull()
        ->and(Production::query()->where('name', 'Vierde')->sole()->inventory_id)->toBe($second->id);
});

test('rights follow from what someone does, as long as the production runs', function () {
    ($this->start)();
    $inventory = Inventory::query()->sole();
    $director = ($this->person)(MemberRole::Director);
    $head = ($this->person)(head: Department::Props);
    $crew = ProductionMember::factory()->role(MemberRole::Department, Department::Props)->for($this->production)->create();
    $status = fn (ProductionMember $member, string $route = 'inventories.show') => $this->actingAs($member->user)->get(route($route, $inventory))->status();
    $menu = fn (ProductionMember $member) => $this->actingAs($member->user)->get(route('productions.show', $this->production))->inertiaProps('currentProduction.inventory_id');

    expect($status($director))->toBe(200)->and($status($head))->toBe(200)
        ->and($status($crew))->toBe(404)->and($status(($this->person)()))->toBe(404)
        ->and($status($head, 'inventories.edit'))->toBe(403)
        ->and($status($this->director, 'inventories.edit'))->toBe(200)
        ->and($menu($head))->toBe($inventory->id)->and($menu($crew))->toBeNull();

    $this->production->forceFill(['closed_at' => now()])->save();
    expect($status($director))->toBe(404)->and($status($head))->toBe(404)
        // The manager does not depend on a production.
        ->and($status($this->director))->toBe(200);
});

test('there is always a manager', function () {
    ($this->start)();
    $inventory = Inventory::query()->sole();
    $head = ($this->person)(head: Department::Set);
    $stranger = User::factory()->create();
    $this->actingAs($this->director->user)->delete(route('inventories.managers.destroy', [$inventory, $this->director->user_id]))->assertSessionHasErrors('user_id');
    $this->post(route('inventories.managers.store', $inventory), ['user_id' => $stranger->id])->assertSessionHasErrors('user_id');
    $this->post(route('inventories.managers.store', $inventory), ['user_id' => $head->user_id])->assertSessionHasNoErrors();
    $this->delete(route('inventories.managers.destroy', [$inventory, $this->director->user_id]))->assertRedirect(route('home'));
    expect($inventory->managers()->pluck('users.id')->all())->toBe([$head->user_id]);

    // The account goes: then the directors are it.
    $head->user->delete();
    expect($inventory->isManagedBy($this->director->user))->toBeTrue()
        ->and($inventory->isManagedBy(($this->person)()->user))->toBeFalse();
});
