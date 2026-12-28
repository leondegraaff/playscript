<?php

use App\Models\User;

test('the command creates someone who may create productions', function () {
    $this->artisan('app:create-admin', ['--name' => 'Leon', '--email' => 'Leon@Example.com'])
        ->expectsQuestion(__('console.password'), 'password')
        ->assertSuccessful();

    $user = User::sole();
    expect($user->email)->toBe('leon@example.com')
        ->and($user->can_create_productions)->toBeTrue();
});

test('the command gives an existing user the right', function () {
    $user = User::factory()->create();

    $this->artisan('app:create-admin', ['--email' => $user->email])->assertSuccessful();
    expect($user->fresh()->can_create_productions)->toBeTrue();
});

test('the command refuses invalid input', function () {
    $this->artisan('app:create-admin', ['--name' => 'Leon', '--email' => 'geen-adres'])
        ->expectsQuestion(__('console.password'), 'password')
        ->assertFailed();
    expect(User::count())->toBe(0);
});
