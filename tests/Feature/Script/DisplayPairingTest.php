<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Display;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\DisplayPairing;
use App\Support\QrCode;
use Illuminate\Support\Facades\Auth;
use Inertia\Testing\AssertableInertia;

beforeEach(function () {
    $this->production = Production::factory()->create(['title' => 'Het veer']);
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Noor']);
});

/** What a waiting screen has: its code, and the cookie with its key. */
function waitingScreen(): array
{
    Auth::logout();
    $response = test()->get('/scherm')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('display/waiting'));

    return [$response->inertiaProps('code'), (string) $response->getCookie(DisplayPairing::COOKIE)->getValue()];
}

function screenWith(string $key)
{
    Auth::logout();

    return test()->withCookie(DisplayPairing::COOKIE, $key)->get('/scherm');
}

test('a phone links a screen, and the screen shows the production', function () {
    [$code, $key] = waitingScreen();
    expect($code)->toMatch('/^[34679CDFGHJKMNPQRTWXY]{4}$/');

    $this->actingAs($this->writer->user)->get("/scherm/{$code}")->assertOk()->assertInertia(fn (AssertableInertia $page) => $page
        ->component('auth/pair-display')
        ->where('code', $code)
        ->where('valid', true)
        ->has('writable', 1));
    expect(Display::query()->count())->toBe(0);

    $this->post(route('productions.displays.store', $this->production), ['code' => $code])
        ->assertRedirect(route('productions.displays.index', $this->production));

    screenWith($key)->assertInertia(fn (AssertableInertia $page) => $page
        ->component('display/show')
        ->where('display.title', 'Het veer'));
    expect(Display::query()->sole()->token_hash)->not->toContain($key);

    // The code is used up.
    $this->actingAs($this->writer->user)->post(route('productions.displays.store', $this->production), ['code' => $code])->assertSessionHasErrors('code');
});

test('the code can be typed in small letters and with a space', function () {
    [$code] = waitingScreen();

    $this->actingAs($this->writer->user)
        ->post(route('productions.displays.store', $this->production), ['code' => strtolower(substr($code, 0, 2).' '.substr($code, 2))])
        ->assertSessionHasNoErrors();
    expect(Display::query()->count())->toBe(1);
});

test('someone who is not logged in comes back to the code after that', function () {
    [$code] = waitingScreen();

    $this->get("/scherm/{$code}")->assertRedirect(route('login'));
    expect(session('url.intended'))->toEndWith("/scherm/{$code}");
});

test('a waiting screen keeps its code until that expires, and then has a new one', function () {
    [$code, $key] = waitingScreen();
    expect(screenWith($key)->inertiaProps('code'))->toBe($code);

    $this->travel(DisplayPairing::CODE_MINUTES + 1)->minutes();
    expect(screenWith($key)->inertiaProps('code'))->not->toBe($code);

    $this->actingAs($this->writer->user)->post(route('productions.displays.store', $this->production), ['code' => $code])->assertSessionHasErrors('code');
    $this->get("/scherm/{$code}")->assertInertia(fn (AssertableInertia $page) => $page->where('valid', false));
    expect(Display::query()->count())->toBe(0);
});

test('whoever does not write links nothing', function (MemberRole $role, ?Department $department) {
    [$code] = waitingScreen();
    $member = ProductionMember::factory()->for($this->production)->role($role, $department)->create(['is_department_head' => $department !== null]);
    $display = $this->production->displays()->create(['linked_by' => $this->writer->id, 'token_hash' => hash('sha256', 'x'), 'code' => 'AAAA', 'expires_at' => now()->addHour()]);
    $this->actingAs($member->user);

    $this->get("/scherm/{$code}")->assertNotFound();
    $this->get(route('productions.displays.index', $this->production))->assertNotFound();
    $this->post(route('productions.displays.store', $this->production), ['code' => $code])->assertNotFound();
    $this->post(route('productions.displays.here', $this->production))->assertNotFound();
    $this->delete(route('productions.displays.destroy', [$this->production, $display]))->assertNotFound();
    expect(Display::query()->count())->toBe(1);
})->with([
    'player' => [MemberRole::Actor, null],
    'head of set' => [MemberRole::Department, Department::Set],
]);

test('a screen ends with the rights of whoever linked it', function (Closure $end) {
    [$code, $key] = waitingScreen();
    $this->actingAs($this->writer->user)->post(route('productions.displays.store', $this->production), ['code' => $code]);
    screenWith($key)->assertInertia(fn (AssertableInertia $page) => $page->component('display/show'));

    $end($this->writer, $this->production);

    screenWith($key)->assertInertia(fn (AssertableInertia $page) => $page->component('display/waiting'))->assertDontSee('Het veer');
})->with([
    'another role' => [fn (ProductionMember $member) => $member->update(['role' => MemberRole::Actor])],
    'no member any more' => [fn (ProductionMember $member) => $member->delete()],
    'the production is gone' => [fn ($member, Production $production) => $production->delete()],
    'half a day later' => [fn () => test()->travel(Display::HOURS)->hours()],
    'stopped' => [fn ($member, Production $production) => $production->displays()->sole()->delete()],
]);

test('any writer sees the screens and stops them, but not those of another production', function () {
    [$code] = waitingScreen();
    $this->actingAs($this->writer->user)->post(route('productions.displays.store', $this->production), ['code' => $code]);
    $display = Display::query()->sole();
    $stranger = ProductionMember::factory()->role(MemberRole::Writer)->create();
    $this->actingAs($stranger->user)->delete(route('productions.displays.destroy', [$stranger->production, $display]))->assertNotFound();

    $other = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->actingAs($other->user)->get(route('productions.displays.index', $this->production))->assertInertia(fn (AssertableInertia $page) => $page
        ->component('productions/displays')
        ->where('displays.0.code', $code)
        ->where('displays.0.linked_by', 'Noor'));
    $this->delete(route('productions.displays.destroy', [$this->production, $display]))->assertSessionHasNoErrors();
    expect(Display::query()->count())->toBe(0);
});

test('a laptop shows the production in its own window', function () {
    $response = $this->actingAs($this->writer->user)->post(route('productions.displays.here', $this->production));
    $cookie = $response->getCookie(DisplayPairing::COOKIE);
    expect($cookie->isHttpOnly())->toBeTrue()->and($cookie->getPath())->toBe('/scherm');

    $this->withCookie(DisplayPairing::COOKIE, (string) $cookie->getValue())->post(route('productions.displays.here', $this->production));
    expect(Display::query()->count())->toBe(1);
});

test('the page of the screen has nothing of a user, also when someone is logged in', function () {
    $key = (string) $this->actingAs($this->writer->user)->post(route('productions.displays.here', $this->production))->getCookie(DisplayPairing::COOKIE)->getValue();
    $response = $this->withCookie(DisplayPairing::COOKIE, $key)->get('/scherm');

    $response->assertInertia(fn (AssertableInertia $page) => $page
        ->component('display/show')
        ->where('auth.user', null)
        ->where('productions', [])
        ->where('currentProduction', null));
    expect($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($response->getContent())->not->toContain($this->writer->user->email);
});

test('the key of a screen opens no other page', function () {
    [$code, $key] = waitingScreen();
    $this->actingAs($this->writer->user)->post(route('productions.displays.store', $this->production), ['code' => $code]);
    Auth::logout();

    foreach (['ideas.index', 'plan.index', 'displays.index', 'script', 'show'] as $name) {
        $this->withCookie(DisplayPairing::COOKIE, $key)->get(route("productions.{$name}", $this->production))->assertRedirect(route('login'));
    }
});

test('one address does not get codes without end', function () {
    foreach (range(1, 30) as $try) {
        $this->get('/scherm')->assertOk();
    }

    $this->get('/scherm')->assertTooManyRequests();
});

test('screens that ended are cleared away', function () {
    $extra = ['linked_by' => $this->writer->id, 'code' => 'AAAA'];
    $this->production->displays()->create([...$extra, 'token_hash' => hash('sha256', 'old'), 'expires_at' => now()->subMinute()]);
    $this->production->displays()->create([...$extra, 'token_hash' => hash('sha256', 'new'), 'expires_at' => now()->addMinute()]);
    $this->artisan('model:prune', ['--model' => [Display::class]]);

    expect(Display::query()->pluck('token_hash')->all())->toBe([hash('sha256', 'new')]);
});

test('a code is a square of dark modules', function () {
    $qr = QrCode::of('https://voorbeeld.nl/scherm/K7M4');

    // The corner that a camera looks for: seven dark ones, and then a light one.
    expect($qr['size'])->toBe(29)
        ->and($qr['path'])->toStartWith('M0 0h1v1h-1zM1 0h1v1h-1z')->toContain('M6 0h')
        // Always dark, and light in a code that is mirrored by mistake.
        ->toContain('M8 21h')->not->toContain('M7 0h');
});

test('only the page of the screen can say that the browser is too old', function () {
    $this->get('/scherm')->assertSee('id="old-browser" role="alert" hidden', false)->assertSee('Deze browser is te oud');
    $this->get(route('login'))->assertOk()->assertDontSee('old-browser');
});
