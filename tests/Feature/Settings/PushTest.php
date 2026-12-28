<?php

use App\Http\Controllers\Settings\PushController;
use App\Models\EventAttendee;
use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\Channels\PushChannel;
use App\Notifications\MemberCancelled;
use App\Notifications\SchedulePublished;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Minishlink\WebPush\WebPush;
use Tests\Support\November;

beforeEach(function () {
    $this->travelTo('2026-11-08 12:00');
    // Made for these tests only.
    $keys = ['publicKey' => 'BO5S4jsdeyrEN519DtPSgJheE2uyWftE9s66RBSh3IhEg7S9VUbwSL-PAxe73wh-VBJ_bDxakstyA0F29r5Xlww', 'privateKey' => 'lNFJGkk0hwKMr6bjlw4vwzZSlUIoWkgIsXnbs1j-hfM'];
    config(['services.vapid' => ['public' => $keys['publicKey'], 'private' => $keys['privateKey'], 'subject' => 'https://script.test']]);
    // Any point on the curve will do for a device.
    $this->device = fn (string $name = 'a', string $host = 'fcm.googleapis.com') => [
        'endpoint' => "https://{$host}/send/{$name}", 'public_key' => $keys['publicKey'], 'auth_token' => rtrim(strtr(base64_encode(str_repeat('a', 16)), '+/', '-_'), '='),
    ];
});

/** What went to the push services, with these answers. */
function pushAnswers(int ...$statuses): ArrayObject
{
    $sent = new ArrayObject;
    $stack = HandlerStack::create(new MockHandler(array_map(fn (int $status) => new Response($status), $statuses)));
    $stack->push(Middleware::history($sent));
    app()->bind(WebPush::class, fn ($app, array $with) => new WebPush($with['auth'], client: new Client(['handler' => $stack, 'http_errors' => false])));

    return $sent;
}

/**
 * PHP on Windows makes no keys until OPENSSL_CONF names its openssl.cnf; see docs/ontwikkelen.md.
 *
 * @return array{bool, string}
 */
function withoutOpenssl(): array
{
    return [openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]) === false, 'OpenSSL finds no openssl.cnf'];
}

function addDevice(User $user, array $device): void
{
    test()->actingAs($user)->post(route('push.store'), $device)->assertSessionHasNoErrors();
}

test('a device is turned on and off', function () {
    $user = User::factory()->create();
    $device = ($this->device)();
    $this->actingAs($user)->get(route('notifications.edit'))->assertInertia(fn ($page) => $page
        ->where('channels', ['email', 'push'])->where('push.key', config('services.vapid.public'))->where('push.endpoints', []));

    $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X)');
    addDevice($user, $device);
    addDevice($user, $device);

    expect($user->pushSubscriptions()->sole()->device_label)->toBe('iPhone');
    $this->get(route('notifications.edit'))->assertInertia(fn ($page) => $page->where('push.endpoints', [$device['endpoint']]));

    $this->delete(route('push.destroy'), ['endpoint' => $device['endpoint']]);
    expect(PushSubscription::query()->count())->toBe(0);
});

test('without keys there is no push', function () {
    config(['services.vapid.private' => '']);
    $this->actingAs(User::factory()->create());

    $this->get(route('notifications.edit'))->assertInertia(fn ($page) => $page->where('channels', ['email'])->where('push', null));
    $this->post(route('push.store'), ($this->device)())->assertNotFound();
    $this->put(route('notifications.update'), ['type' => 'reminder', 'channel' => 'push', 'enabled' => false])->assertSessionHasErrors('channel');
});

test('the server sends to push services only', function (string $endpoint) {
    $this->actingAs(User::factory()->create())
        ->post(route('push.store'), [...($this->device)(), 'endpoint' => $endpoint])
        ->assertSessionHasErrors('endpoint');
})->with([
    'https://intranet.example.com/x', 'http://fcm.googleapis.com/x', 'https://127.0.0.1/x', 'https://fcm.googleapis.com.example.com/x',
    'https://fcm.googleapis.com:8080/x', 'https://user@fcm.googleapis.com/x', 'https://example.com/fcm.googleapis.com', 'https://example.com#.push.apple.com',
]);

test('every push service is known', function (string $host) {
    addDevice(User::factory()->create(), ($this->device)('a', $host));

    expect(PushSubscription::query()->count())->toBe(1);
})->with(['fcm.googleapis.com', 'updates.push.services.mozilla.com', 'web.push.apple.com', 'wns2-par02p.notify.windows.com']);

test('a shared device follows who uses it, and signing out ends it', function () {
    [$first, $second] = User::factory()->count(2)->create();
    addDevice($first, ($this->device)('shared'));
    addDevice($first, ($this->device)('other'));
    addDevice($second, ($this->device)('shared'));
    expect(PushSubscription::query()->pluck('user_id', 'endpoint')->all())->toEqual(['https://fcm.googleapis.com/send/shared' => $second->id, 'https://fcm.googleapis.com/send/other' => $first->id]);

    // Nobody can turn off the device of someone else.
    $this->delete(route('push.destroy'), ['endpoint' => 'https://fcm.googleapis.com/send/other']);
    expect($first->pushSubscriptions()->count())->toBe(1);

    $id = $second->pushSubscriptions()->sole()->id;
    $this->withCookie(PushController::COOKIE, (string) $id)->post(route('logout'));
    expect($second->pushSubscriptions()->count())->toBe(0)->and($first->pushSubscriptions()->count())->toBe(1);
});

test('a release reaches every device once, and a device that is gone is forgotten', function () {
    Mail::fake();
    $november = new November;
    $selma = $november->players['Selma']->user;
    addDevice($selma, ($this->device)('gone'));
    addDevice($selma, ($this->device)('phone'));
    addDevice($november->players['Freya']->user, ($this->device)('not-called'));
    $sent = pushAnswers(410, 201);

    $november->save(['publish' => true]);

    expect(array_map(fn (array $row) => (string) $row['request']->getUri(), $sent->getArrayCopy()))->toBe(['https://fcm.googleapis.com/send/gone', 'https://fcm.googleapis.com/send/phone'])
        ->and($sent[1]['request']->getHeaderLine('Authorization'))->toStartWith('vapid t=')
        ->and($sent[1]['request']->getHeaderLine('Content-Encoding'))->toBe('aes128gcm')
        // Encrypted: the push service cannot read it.
        ->and((string) $sent[1]['request']->getBody())->not->toContain('november')
        ->and($selma->pushSubscriptions()->pluck('endpoint')->all())->toBe(['https://fcm.googleapis.com/send/phone']);
})->skip(...withoutOpenssl());

test('push is chosen apart from mail', function () {
    Notification::fake();
    $november = new November;
    $selma = $november->players['Selma']->user;
    $greet = $november->players['Greet']->user;
    addDevice($selma, ($this->device)());
    $this->put(route('notifications.update'), ['type' => 'schedule_published', 'channel' => 'email', 'enabled' => false]);
    $november->save(['publish' => true]);

    Notification::assertSentTo($selma, SchedulePublished::class, fn ($notice, array $channels) => $channels === [PushChannel::class]);
    Notification::assertSentTo($greet, SchedulePublished::class, fn ($notice, array $channels) => $channels === ['mail']);
});

test('a lock screen does not tell why someone cancelled', function () {
    $november = new November;
    $event = $november->save(['publish' => true]);
    /** @var EventAttendee $row */
    $row = $event->attendees()->where('production_member_id', $november->players['Pien']->id)->sole();
    $row->update(['response' => 'cancelled', 'cancel_reason' => 'Griep']);
    $notice = new MemberCancelled($november->director, $row);

    expect($notice->pushBody($notice->text()))->toBe('Dinsdag 10 november, 20:15 · Repetitie · Scène 4 en 1');
});

test('the tool can be put on a home screen', function () {
    $manifest = $this->get('/manifest.webmanifest')->assertOk()->assertHeader('Content-Type', 'application/manifest+json')->json();

    expect($manifest)->toMatchArray(['name' => config('app.name'), 'display' => 'standalone', 'start_url' => '/']);
    foreach ($manifest['icons'] as $icon) {
        expect(getimagesize(public_path($icon['src'])))->toMatchArray([0 => (int) $icon['sizes'], 1 => (int) $icon['sizes']]);
    }
    expect(public_path('sw.js'))->toBeFile();
});

test('the command makes the keys', function () {
    $this->artisan('push:keys')->expectsOutputToContain('VAPID_PUBLIC_KEY=')->assertSuccessful();
})->skip(...withoutOpenssl());
