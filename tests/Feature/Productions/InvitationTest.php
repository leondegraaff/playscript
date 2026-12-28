<?php

use App\Models\ProductionMember;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->member = ProductionMember::factory()->invited()->create(['display_name' => 'Selma']);
    $this->url = route('invitations.accept', $this->member->invite_token);
});

test('a guest creates an account through the link and joins', function () {
    $this->get(route('invitations.show', $this->member->invite_token))
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/invitation')
            ->where('displayName', 'Selma'));

    $this->post($this->url, [
        'name' => 'Selma', 'email' => 'Selma@Example.com',
        'password' => 'password', 'password_confirmation' => 'password',
    ])->assertRedirect(route('productions.show', $this->member->production));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->email)->toBe('selma@example.com')
        ->and($user->can_create_productions)->toBeFalse()
        ->and($this->member->fresh()->user_id)->toBe($user->id)
        ->and($this->member->fresh()->invite_token)->toBeNull();
});

test('a link works only once', function () {
    $this->actingAs(User::factory()->create())->post($this->url)->assertRedirect();
    $this->actingAs(User::factory()->create())->post($this->url)->assertNotFound();
});

test('someone with an account joins without a new one', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post($this->url)->assertRedirect(route('productions.show', $this->member->production));
    expect($this->member->fresh()->user_id)->toBe($user->id)
        ->and(User::count())->toBe(1);
});

test('after logging in a guest returns to the invitation', function () {
    $user = User::factory()->create();
    $show = route('invitations.show', $this->member->invite_token);

    $this->get($show)->assertOk();
    $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])->assertRedirect($show);
});

test('a member who opens an invite for someone else leaves it intact', function () {
    $existing = ProductionMember::factory()->for($this->member->production)->create();

    $this->actingAs($existing->user);
    $this->get(route('invitations.show', $this->member->invite_token))->assertRedirect();
    $this->post($this->url)->assertRedirect();
    expect($this->member->fresh()->invite_token)->toBe($this->member->invite_token);
});

test('an invalid registration leaves the invitation open', function () {
    $user = User::factory()->create();

    $this->post($this->url, ['name' => 'X', 'email' => $user->email, 'password' => 'password', 'password_confirmation' => 'password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
    expect($this->member->fresh()->invite_token)->not->toBeNull();
});

test('there is no open registration', function () {
    $this->post('/register', ['name' => 'X', 'email' => 'x@example.com', 'password' => 'password'])->assertNotFound();
});
