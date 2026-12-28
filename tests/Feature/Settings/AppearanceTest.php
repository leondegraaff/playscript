<?php

use App\Enums\Appearance;
use App\Models\User;

test('the choice is saved per user and rendered in the page', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->patch(route('appearance.update'), ['appearance' => 'dark'])->assertSessionHasNoErrors();
    expect($user->fresh()->appearance)->toBe(Appearance::Dark);

    $this->get(route('appearance.edit'))->assertSee('data-theme="dark"', false);
});

test('system leaves the theme to the browser', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertDontSee('data-theme', false);
});

test('unknown values are refused', function () {
    $this->actingAs(User::factory()->create())
        ->patch(route('appearance.update'), ['appearance' => 'pink'])
        ->assertSessionHasErrors('appearance');
});
