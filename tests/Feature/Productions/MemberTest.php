<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\ProductionInvitation;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->admin = ProductionMember::factory()->for($this->production)->role(MemberRole::Admin)->create();
});

test('roles without the right to manage people reach none of the member routes', function (MemberRole $role, ?Department $department) {
    $user = User::factory()->create();
    ProductionMember::factory()->for($this->production)->for($user)->role($role, $department)->create();
    $target = ProductionMember::factory()->for($this->production)->invited()->create();
    $this->actingAs($user);

    $this->get(route('productions.members.index', $this->production))->assertForbidden();
    $this->post(route('productions.members.store', $this->production), ['display_name' => 'X', 'role' => 'admin'])->assertForbidden();
    $this->patch(route('productions.members.update', [$this->production, $target]), ['display_name' => 'X', 'role' => 'admin'])->assertForbidden();
    $this->delete(route('productions.members.destroy', [$this->production, $target]))->assertForbidden();
    $this->post(route('productions.members.renew-invite', [$this->production, $target]))->assertForbidden();

    expect($target->fresh()->only('role', 'invite_token'))->toEqual($target->only('role', 'invite_token'));
})->with([
    'writer' => [MemberRole::Writer, null],
    'department' => [MemberRole::Department, Department::Tech],
    'actor' => [MemberRole::Actor, null],
]);

test('an actor sees no member data on the dashboard', function () {
    $actor = ProductionMember::factory()->for($this->production)->create();

    $this->actingAs($actor->user)->get(route('productions.show', $this->production))
        ->assertInertia(fn ($page) => $page->where('members', null)->where('currentProduction.can.manage_members', false));
});

test('the director adds a member with an invite link', function () {
    Notification::fake();
    $director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();

    $this->actingAs($director->user)
        ->post(route('productions.members.store', $this->production), [
            'display_name' => 'Ruben', 'role' => 'department', 'department' => 'props',
        ])->assertSessionHasNoErrors();

    $member = $this->production->members()->where('display_name', 'Ruben')->sole();
    expect($member->department)->toBe(Department::Props)
        ->and($member->invite_token)->not->toBeNull();
    Notification::assertNothingSent();
});

test('with an e-mail address the link is mailed', function () {
    Notification::fake();

    $this->actingAs($this->admin->user)
        ->post(route('productions.members.store', $this->production), [
            'display_name' => 'Selma', 'role' => 'actor', 'email' => 'selma@example.com',
        ])->assertSessionHasNoErrors();

    $member = $this->production->members()->where('display_name', 'Selma')->sole();
    Notification::assertSentOnDemand(
        ProductionInvitation::class,
        fn ($notification, $channels, $notifiable) => $notifiable->routes['mail'] === 'selma@example.com'
            && $notification->toMail()->actionUrl === $member->inviteUrl(),
    );
});

test('a department is required for the role department and dropped for others', function () {
    $this->actingAs($this->admin->user);
    $url = route('productions.members.store', $this->production);

    $this->post($url, ['display_name' => 'Ruben', 'role' => 'department'])->assertSessionHasErrors('department');
    $this->post($url, ['display_name' => 'Selma', 'role' => 'actor', 'department' => 'tech'])->assertSessionHasNoErrors();

    expect($this->production->members()->where('display_name', 'Selma')->sole()->department)->toBeNull();
});

test('only a department has a head', function () {
    $this->actingAs($this->admin->user);
    $url = route('productions.members.store', $this->production);

    $this->post($url, ['display_name' => 'Daan', 'role' => 'department', 'department' => 'band', 'is_department_head' => '1'])->assertSessionHasNoErrors();
    $this->post($url, ['display_name' => 'Selma', 'role' => 'actor', 'is_department_head' => '1'])->assertSessionHasNoErrors();

    $daan = $this->production->members()->where('display_name', 'Daan')->sole();
    expect($daan->is_department_head)->toBeTrue()
        ->and($this->production->members()->where('display_name', 'Selma')->sole()->is_department_head)->toBeFalse();

    // An unticked box is not sent.
    $this->patch(route('productions.members.update', [$this->production, $daan]), ['display_name' => 'Daan', 'role' => 'department', 'department' => 'band'])->assertSessionHasNoErrors();
    expect($daan->fresh()->is_department_head)->toBeFalse();
});

test('a production keeps at least one manager', function () {
    ProductionMember::factory()->for($this->production)->role(MemberRole::Admin)->invited()->create();
    $this->actingAs($this->admin->user);
    $route = [$this->production, $this->admin];

    $this->patch(route('productions.members.update', $route), ['display_name' => 'X', 'role' => 'actor'])->assertSessionHasErrors('role');
    $this->delete(route('productions.members.destroy', $route))->assertSessionHasErrors('member');
    expect($this->admin->fresh()->role)->toBe(MemberRole::Admin);

    ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->patch(route('productions.members.update', $route), ['display_name' => 'X', 'role' => 'actor'])->assertRedirect(route('home'));
    expect($this->admin->fresh()->role)->toBe(MemberRole::Actor);
});

test('members of another production cannot be changed through this one', function () {
    $other = ProductionMember::factory()->create();

    $this->actingAs($this->admin->user)
        ->delete(route('productions.members.destroy', [$this->production, $other]))
        ->assertNotFound();
    expect($other->fresh())->not->toBeNull();
});

test('a new invite link replaces the old one', function () {
    $member = ProductionMember::factory()->for($this->production)->invited()->create();
    $old = $member->invite_token;
    $this->actingAs($this->admin->user);

    $this->post(route('productions.members.renew-invite', [$this->production, $member]))->assertSessionHasNoErrors();
    expect($member->fresh()->invite_token)->not->toBe($old);
    $this->get(route('invitations.show', $old))->assertNotFound();

    $this->post(route('productions.members.renew-invite', [$this->production, $this->admin]))->assertConflict();
});

test('the only manager cannot delete the account', function () {
    $this->actingAs($this->admin->user);

    $this->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasErrors('password');
    expect($this->admin->user->fresh())->not->toBeNull();
});

test('deleting an account keeps the member by name', function () {
    $actor = ProductionMember::factory()->for($this->production)->create();

    $this->actingAs($actor->user)->delete(route('profile.destroy'), ['password' => 'password'])->assertSessionHasNoErrors();
    expect($actor->fresh()->user_id)->toBeNull()
        ->and($actor->fresh()->display_name)->toBe($actor->display_name);
});
