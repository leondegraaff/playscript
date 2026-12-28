<?php

use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Support\Facades\Notification;

function requestLoginLink(User $user): string
{
    Notification::fake();
    test()->post(route('login-link.store'), ['email' => $user->email]);
    $token = '';
    Notification::assertSentTo($user, LoginLink::class, function (LoginLink $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    return $token;
}

test('a user logs in with a link, once', function () {
    $user = User::factory()->create();
    $token = requestLoginLink($user);

    $this->get(route('login-link.show', $token))->assertOk();
    $this->assertGuest();

    $this->post(route('login-link.login', $token))->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);

    $this->post(route('logout'));
    $this->post(route('login-link.login', $token))->assertSessionHasErrors('token');
    $this->assertGuest();
});

test('a link expires', function () {
    $token = requestLoginLink(User::factory()->create());

    $this->travel(16)->minutes();
    $this->post(route('login-link.login', $token))->assertSessionHasErrors('token');
    $this->assertGuest();
});

test('the answer does not reveal whether an address is known', function () {
    Notification::fake();

    $known = $this->post(route('login-link.store'), ['email' => User::factory()->create()->email]);
    $unknown = $this->post(route('login-link.store'), ['email' => 'niemand@example.com']);

    expect($known->getSession()->get('status'))->toBe(__('messages.login_link_sent'));
    $unknown->assertSessionHasNoErrors()->assertSessionHas('status', __('messages.login_link_sent'));
    Notification::assertCount(1);
});

test('two factor authentication still applies', function () {
    $user = User::factory()->withTwoFactor()->create();
    $token = requestLoginLink($user);

    $this->post(route('login-link.login', $token))->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
    $this->get(route('two-factor.login'))->assertOk();
});

test('requests are limited per address', function () {
    foreach (range(1, 3) as $ignored) {
        $this->post(route('login-link.store'), ['email' => 'x@example.com'])->assertRedirect();
    }

    $this->post(route('login-link.store'), ['email' => 'x@example.com'])->assertTooManyRequests();
});
