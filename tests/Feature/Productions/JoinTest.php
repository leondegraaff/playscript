<?php

use App\Enums\ApplicationStatus;
use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\PartSize;
use App\Models\Application;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\Job;
use Illuminate\Routing\Route as RouteDefinition;
use Illuminate\Support\Facades\Route;

/** A production whose link is on, for everything there is to do. */
function openProduction(string $until = '2026-11-30'): Production
{
    $production = Production::factory()->create(['name' => 'Besloten Voorstelling']);
    $production->customRoles()->create(['name' => 'Kantine']);
    $link = $production->joinLink()->make(['until' => $until, 'options' => array_keys(Job::options($production))]);
    $link->renew();
    $link->save();

    return $production->refresh();
}

/** @param list<string> $choices */
function applicationOf(Production $production, User $user, array $choices = ['actor']): Application
{
    test()->actingAs($user)->post(route('join.store', $production->joinLink->token), ['choices' => $choices])->assertSessionHasNoErrors();

    return $production->applications()->where('user_id', $user->id)->sole();
}

const NEW_ACCOUNT = ['name' => 'Iemand Nieuw', 'email' => 'nieuw@example.com', 'password' => 'een-lang-wachtwoord', 'password_confirmation' => 'een-lang-wachtwoord'];

beforeEach(fn () => $this->travelTo('2026-11-02 12:00'));

test('a director turns the link on, changes it and turns it off', function () {
    $production = Production::factory()->create();
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user);

    $this->put(route('productions.join-link.update', $production), ['until' => '2026-11-01', 'options' => []])
        ->assertSessionHasErrors(['until', 'options']);
    $this->put(route('productions.join-link.update', $production), ['until' => '2026-11-20', 'options' => ['admin']])
        ->assertSessionHasErrors('options.0');
    $this->put(route('productions.join-link.update', $production), ['until' => '2026-11-20', 'options' => ['actor', 'department:set']])
        ->assertSessionHasNoErrors();
    $token = $production->refresh()->joinLink->token;

    $this->put(route('productions.join-link.update', $production), ['until' => '2026-11-25', 'options' => ['actor']]);
    expect($production->refresh()->joinLink)->token->toBe($token)->until->toBe('2026-11-25')->options->toBe(['actor']);

    $this->post(route('productions.join-link.renew', $production));
    expect($production->refresh()->joinLink->token)->not->toBe($token);
    $this->delete(route('productions.join-link.destroy', $production));
    expect($production->refresh()->joinLink)->toBeNull();
});

test('only who manages the members has the link', function () {
    $production = openProduction();
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Writer)->create()->user);

    $this->put(route('productions.join-link.update', $production), ['until' => '2026-11-20', 'options' => ['actor']])->assertForbidden();
    $this->post(route('productions.join-link.renew', $production))->assertForbidden();
    $this->delete(route('productions.join-link.destroy', $production))->assertForbidden();
    $this->post(route('productions.custom-roles.store', $production), ['name' => 'Bar'])->assertForbidden();
});

test('someone without an account makes one and asks to take part', function () {
    $production = openProduction();
    $kantine = $production->customRoles()->sole();

    $this->get(route('join.show', $production->joinLink->token))
        ->assertInertia(fn ($page) => $page->component('auth/join')->where('production.name', 'Besloten Voorstelling')->has('jobs', 8));
    $this->post(route('join.store', $production->joinLink->token), [
        ...NEW_ACCOUNT, 'choices' => ['actor', 'department:set', "custom:{$kantine->id}"], 'part_size' => 'small', 'note' => 'Ik kan ook timmeren',
    ])->assertSessionHasNoErrors()->assertRedirect(route('applications.show', Application::query()->sole()));

    $user = User::query()->where('email', 'nieuw@example.com')->sole();
    $this->assertAuthenticatedAs($user);
    expect($user->applications()->sole())
        ->status->toBe(ApplicationStatus::Open)
        ->part_size->toBe(PartSize::Small)
        ->note->toBe('Ik kan ook timmeren')
        ->keys()->toBe(['actor', 'department:set', "custom:{$kantine->id}"])
        ->and($production->members()->where('user_id', $user->id)->exists())->toBeFalse();
});

test('without a choice no account is made', function () {
    $production = openProduction();

    $this->post(route('join.store', $production->joinLink->token), NEW_ACCOUNT)->assertSessionHasErrors('choices');
    $this->post(route('join.store', $production->joinLink->token), [...NEW_ACCOUNT, 'choices' => ['director']])->assertSessionHasErrors('choices.0');

    expect(User::query()->where('email', 'nieuw@example.com')->exists())->toBeFalse()->and(Application::query()->count())->toBe(0);
});

test('someone with an account logs in and comes back', function () {
    $production = openProduction();
    $user = User::factory()->create(['email' => 'bekend@example.com']);
    $url = route('join.show', $production->joinLink->token);

    $this->get($url)->assertOk();
    $this->post(route('login.store'), ['email' => 'bekend@example.com', 'password' => 'password'])->assertRedirect($url);

    expect(applicationOf($production, $user, ['department:band'])->part_size)->toBeNull();
});

test('a link that ended says nothing and makes no account', function (Closure $end) {
    $production = openProduction();
    $token = $production->joinLink->token;
    $end($production);

    $this->get(route('join.show', $token))->assertOk()->assertDontSee('Besloten Voorstelling')
        ->assertInertia(fn ($page) => $page->where('production', null)->missing('jobs'));
    $this->post(route('join.store', $token), [...NEW_ACCOUNT, 'choices' => ['actor']])->assertRedirect(route('join.show', $token));

    expect(User::query()->where('email', 'nieuw@example.com')->exists())->toBeFalse()->and(Application::query()->count())->toBe(0);
})->with([
    'the day has passed' => fn () => test()->travelTo('2026-12-01 12:00'),
    'renewed' => function (Production $production): void {
        $production->joinLink->renew();
        $production->joinLink->save();
    },
    'turned off' => fn (Production $production) => $production->joinLink->delete(),
    'production closed' => fn (Production $production) => $production->forceFill(['closed_at' => now()])->save(),
]);

test('the link still works on its last day', function () {
    $production = openProduction('2026-11-02');

    $this->get(route('join.show', $production->joinLink->token))->assertInertia(fn ($page) => $page->has('jobs'));
});

test('making accounts has a maximum per hour', function () {
    $production = openProduction();

    foreach (range(1, 100) as $_) {
        $this->post(route('join.store', $production->joinLink->token), [])->assertSessionHasErrors('choices');
    }

    $this->post(route('join.store', $production->joinLink->token), [...NEW_ACCOUNT, 'choices' => ['actor']])->assertTooManyRequests();
    expect(User::query()->where('email', 'nieuw@example.com')->exists())->toBeFalse();
});

test('who applied gets into the production by no address at all', function () {
    $production = openProduction();
    $user = User::factory()->create();
    applicationOf($production, $user);
    $routes = array_filter(iterator_to_array(Route::getRoutes()), fn (RouteDefinition $route) => str_starts_with($route->uri(), 'productions/{production}'));

    expect(count($routes))->toBeGreaterThan(100);

    foreach ($routes as $route) {
        $url = url(preg_replace(['/{production}/', '/{[^}]+}/'], [$production->slug, '1'], $route->uri()));
        $status = $this->actingAs($user)->call($route->methods()[0], $url)->status();
        expect($status)->toBe(404, "{$route->methods()[0]} {$url}");
    }

    $this->get(route('productions.index'))->assertInertia(fn ($page) => $page->where('productions', [])->has('applications', 1));
});

test('someone changes and withdraws what was asked, also when the link ended', function () {
    $production = openProduction();
    $user = User::factory()->create();
    $application = applicationOf($production, $user, ['actor']);
    $production->joinLink->delete();

    $this->patch(route('applications.update', $application), ['choices' => []])->assertSessionHasErrors('choices');
    $this->patch(route('applications.update', $application), ['choices' => ['writer'], 'part_size' => 'large'])->assertSessionHasNoErrors();
    expect($application->refresh())->keys()->toBe(['writer'])->part_size->toBeNull();

    $this->delete(route('applications.destroy', $application))->assertRedirect(route('home'));
    expect($application->refresh()->status)->toBe(ApplicationStatus::Withdrawn);
    $this->patch(route('applications.update', $application), ['choices' => ['actor']])->assertConflict();
});

test('who withdrew can ask again, who was declined cannot', function () {
    $production = openProduction();
    $user = User::factory()->create();
    $application = applicationOf($production, $user);
    $application->decide(ApplicationStatus::Withdrawn);

    expect(applicationOf($production, $user, ['writer']))->id->toBe($application->id)->status->toBe(ApplicationStatus::Open);

    $application->refresh()->decide(ApplicationStatus::Declined);
    $this->post(route('join.store', $production->joinLink->token), ['choices' => ['actor']])->assertRedirect(route('applications.show', $application));
    expect($application->refresh()->status)->toBe(ApplicationStatus::Declined);
});

test('an application is only for who made it', function () {
    $production = openProduction();
    $application = applicationOf($production, User::factory()->create());
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user);

    $this->get(route('applications.show', $application))->assertNotFound();
    $this->patch(route('applications.update', $application), ['choices' => ['actor']])->assertNotFound();
    $this->delete(route('applications.destroy', $application))->assertNotFound();
});

test('a member has no use for the link', function () {
    $production = openProduction();
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Actor)->create()->user);

    $this->get(route('join.show', $production->joinLink->token))->assertRedirect(route('productions.show', $production));
    $this->post(route('join.store', $production->joinLink->token), ['choices' => ['writer']])->assertRedirect(route('productions.show', $production));
    expect(Application::query()->count())->toBe(0);
});

test('an own function gives no rights and is a group', function () {
    $production = openProduction();
    $kantine = $production->customRoles()->sole();
    $member = ProductionMember::factory()->for($production)->role(MemberRole::Actor)->create();
    $member->setRoles([MemberRole::Actor], [], [], [$kantine->id]);

    expect($member->fresh())
        ->isOnlyActor()->toBeTrue()
        ->canEditScript()->toBeFalse()
        ->canManageMembers()->toBeFalse()
        ->canManageWork(null)->toBeFalse()
        ->canManageWork(Department::Set)->toBeFalse()
        ->rolesToArray()->toBe(['does' => ['actor'], 'departments' => [], 'heads' => [], 'custom' => [['id' => $kantine->id, 'name' => 'Kantine']]])
        ->and(array_map(fn ($group) => $group->key(), $member->fresh()->groups()))->toContain('players', "custom_role:{$kantine->id}");
});

test('an own function is unique, and stays while someone does it', function () {
    $production = openProduction();
    $kantine = $production->customRoles()->sole();
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user);

    $this->post(route('productions.custom-roles.store', $production), ['name' => 'Kantine'])->assertSessionHasErrors('name');
    $this->patch(route('productions.custom-roles.update', [$production, $kantine]), ['name' => 'Bar'])->assertSessionHasNoErrors();
    $this->post(route('productions.members.store', $production), ['display_name' => 'Iemand', 'custom' => [$kantine->id]])->assertSessionHasNoErrors();
    $this->delete(route('productions.custom-roles.destroy', [$production, $kantine]))->assertSessionHasErrors('name');

    $production->members()->where('display_name', 'Iemand')->sole()->setRoles([MemberRole::Actor]);
    $this->delete(route('productions.custom-roles.destroy', [$production, $kantine]))->assertSessionHasNoErrors();
    expect($production->customRoles()->count())->toBe(0);
});

test('an own function of another production cannot be given', function () {
    $production = openProduction();
    $other = Production::factory()->create()->customRoles()->create(['name' => 'Elders']);
    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user);

    $this->post(route('productions.members.store', $production), ['display_name' => 'Iemand', 'custom' => [$other->id]])->assertSessionHasErrors('custom.0');
});

test('old applications go, and open ones when the production closes', function () {
    $production = openProduction();
    $applications = collect(['declined', 'withdrawn', 'open'])->mapWithKeys(fn (string $status) => [$status => applicationOf($production, User::factory()->create())]);
    $applications['declined']->decide(ApplicationStatus::Declined);
    $applications['withdrawn']->decide(ApplicationStatus::Withdrawn);

    $this->travel(29)->days();
    $this->artisan('model:prune', ['--model' => [Application::class]]);
    expect(Application::query()->count())->toBe(3);
    $this->travel(2)->days();
    $this->artisan('model:prune', ['--model' => [Application::class]]);
    expect(Application::query()->pluck('id')->all())->toBe([$applications['open']->id]);

    $this->actingAs(ProductionMember::factory()->for($production)->role(MemberRole::Admin)->create()->user)
        ->post(route('productions.closure.store', $production));
    expect(Application::query()->count())->toBe(0)->and(User::query()->whereKey($applications['open']->user_id)->exists())->toBeTrue();
});
