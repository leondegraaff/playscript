<?php

use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function creator(): User
{
    $user = User::factory()->create();
    $user->forceFill(['can_create_productions' => true])->save();

    return $user;
}

test('someone with the right creates a production and becomes its admin', function () {
    $user = creator();

    $this->actingAs($user)
        ->post(route('productions.store'), ['name' => 'Winterspel 2026', 'title' => 'Het oude station', 'year' => 2026])
        ->assertRedirect(route('productions.show', 'winterspel-2026'));

    $production = Production::sole();
    expect($production->memberFor($user)?->roles())->toBe([MemberRole::Admin]);
});

test('someone without the right cannot create a production', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('productions.create'))->assertForbidden();
    $this->post(route('productions.store'), ['name' => 'Winterspel'])->assertForbidden();
    expect(Production::count())->toBe(0);
});

test('slugs are unique and never collide with a route', function () {
    expect(Production::create(['name' => 'Winterspel'])->slug)->toBe('winterspel')
        ->and(Production::create(['name' => 'Winterspel'])->slug)->toBe('winterspel-2')
        ->and(Production::create(['name' => 'Create'])->slug)->toBe('create-2')
        ->and(Production::create(['name' => '!!!'])->slug)->toBe('productie');
});

test('guests are sent to the login page', function () {
    $production = Production::factory()->create();

    $this->get(route('home'))->assertRedirect(route('login'));
    $this->get(route('productions.show', $production))->assertRedirect(route('login'));
});

test('a production does not exist for someone who is not a member', function () {
    $production = Production::factory()->create();
    $this->actingAs(creator());

    $this->get(route('productions.show', $production))->assertNotFound();
    $this->get(route('productions.script', $production))->assertNotFound();
    $this->get(route('productions.members.index', $production))->assertNotFound();
});

test('every member can open the dashboard and the script', function (MemberRole $role) {
    $member = ProductionMember::factory()->role($role)->create();
    $this->actingAs($member->user);

    $this->get(route('productions.show', $member->production))->assertOk();
    $this->get(route('productions.script', $member->production))->assertOk();
})->with(MemberRole::cases());

test('a page that is not allowed says so in Dutch', function () {
    $member = ProductionMember::factory()->role(MemberRole::Actor)->create();

    $this->actingAs($member->user)
        ->get(route('productions.members.index', $member->production))
        ->assertForbidden()
        ->assertSee('Geen toegang');
});

test('home opens the only production, and otherwise the last one visited', function () {
    $user = User::factory()->create();
    $first = ProductionMember::factory()->for($user)->create()->production;
    $this->actingAs($user)->get(route('home'))->assertRedirect(route('productions.show', $first));

    $second = ProductionMember::factory()->for($user)->create()->production;
    $this->get(route('home'))->assertRedirect(route('productions.index'));

    $this->get(route('productions.show', $second))->assertOk();
    $this->get(route('home'))->assertRedirect(route('productions.show', $second));
});

test('only own productions are listed', function () {
    $user = User::factory()->create();
    $own = ProductionMember::factory()->for($user)->create()->production;
    Production::factory()->create();

    $this->actingAs($user)->get(route('productions.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('productions', 1)
            ->where('productions.0.slug', $own->slug));
});

test('rights differ per production', function () {
    $user = User::factory()->create();
    $directing = ProductionMember::factory()->for($user)->role(MemberRole::Director)->create()->production;
    $acting = ProductionMember::factory()->for($user)->role(MemberRole::Actor)->create()->production;

    expect($user->can('manageMembers', $directing))->toBeTrue()
        ->and($user->can('manageMembers', $acting))->toBeFalse()
        ->and($user->can('view', $acting))->toBeTrue();
});
