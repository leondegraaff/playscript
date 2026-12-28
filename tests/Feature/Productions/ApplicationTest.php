<?php

use App\Enums\ApplicationStatus;
use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Application;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\Admitted;
use Illuminate\Support\Facades\Notification;

/** @param list<string> $choices */
function applicantFor(Production $production, array $choices = ['actor'], string $name = 'Iemand'): Application
{
    $application = new Application;
    $application->production()->associate($production);
    $application->user()->associate(User::factory()->create(['name' => $name]));
    $application->ask(['choices' => $choices, 'part_size' => 'large', 'note' => 'Ik kan niet in maart']);

    return $application;
}

function directorOf(Production $production): User
{
    return ProductionMember::factory()->for($production)->role(MemberRole::Director)->create()->user;
}

beforeEach(fn () => Notification::fake());

test('a director sees who asked and what for', function () {
    $production = Production::factory()->create();
    applicantFor($production, ['actor', 'department:set'], 'Marit');
    applicantFor($production)->decide(ApplicationStatus::Withdrawn);
    ProductionMember::factory()->for($production)->create(['user_id' => null, 'display_name' => 'Zonder account']);

    $this->actingAs(directorOf($production))->get(route('productions.applications.index', $production))
        ->assertInertia(fn ($page) => $page->component('productions/applications')
            ->has('applications', 1)
            ->where('applications.0.name', 'Marit')
            ->where('applications.0.choices', ['actor', 'department:set'])
            ->where('applications.0.part_size', 'large')
            ->where('withoutAccount.0.display_name', 'Zonder account'));
});

test('nobody else sees or decides about it', function (MemberRole $role, ?Department $department) {
    $production = Production::factory()->create();
    $application = applicantFor($production);
    $this->actingAs(ProductionMember::factory()->for($production)->role($role, $department, isHead: true)->create()->user);

    $this->get(route('productions.applications.index', $production))->assertForbidden();
    $this->post(route('productions.applications.admit', $production), ['applications' => [$application->id], 'roles' => ['actor']])->assertForbidden();
    $this->post(route('productions.applications.decline', [$production, $application]))->assertForbidden();
})->with(['writer' => [MemberRole::Writer, null], 'head' => [MemberRole::Department, Department::Set], 'player' => [MemberRole::Actor, null]]);

test('someone is let in with what the director chose, and hears it once', function () {
    $production = Production::factory()->create();
    $application = applicantFor($production, ['actor', 'department:set'], 'Marit');

    $this->actingAs(directorOf($production))->post(route('productions.applications.admit', $production), [
        'applications' => [$application->id], 'roles' => ['writer'], 'departments' => ['set'], 'heads' => ['set'],
    ])->assertSessionHasNoErrors();

    $member = $production->memberFor($application->user);
    expect($member)->display_name->toBe('Marit')->rolesToArray()->toBe(['does' => ['writer'], 'departments' => ['set'], 'heads' => ['set'], 'custom' => []])
        ->and($application->refresh())->status->toBe(ApplicationStatus::Admitted)->production_member_id->toBe($member->id);
    Notification::assertSentTimes(Admitted::class, 1);
    Notification::assertSentTo($application->user, Admitted::class, fn (Admitted $notice) => array_column($notice->text()->items, 'title') === ['Schrijver', 'Decor, afdelingshoofd']);

    $this->actingAs($application->user)->get(route('productions.show', $production))->assertOk();
    $this->get(route('applications.show', $application))->assertRedirect(route('productions.show', $production));
});

test('what someone wanted stays with the member', function () {
    $production = Production::factory()->create();
    $application = applicantFor($production, ['actor', 'department:set'], 'Aaltje');
    $director = directorOf($production);
    $this->actingAs($director)->post(route('productions.applications.admit', $production), ['applications' => [$application->id], 'roles' => ['actor']]);

    $this->get(route('productions.members.index', $production))->assertInertia(fn ($page) => $page
        ->where('members', fn ($members) => collect($members)->firstWhere('display_name', 'Aaltje')['asked'] === ['actor', 'department:set']));
});

test('ten people are let in at once', function () {
    $production = Production::factory()->create();
    $kantine = $production->customRoles()->create(['name' => 'Kantine']);
    $applications = collect(range(1, 10))->map(fn (int $number) => applicantFor($production, ['actor'], "Aanmelder {$number}"));

    $this->actingAs(directorOf($production))->post(route('productions.applications.admit', $production), [
        'applications' => $applications->pluck('id')->all(), 'roles' => ['actor'], 'custom' => [$kantine->id],
    ])->assertSessionHasNoErrors();

    expect($production->members()->where('display_name', 'like', 'Aanmelder%')->get())->toHaveCount(10)
        ->each(fn ($member) => $member->rolesToArray()->toBe(['does' => ['actor'], 'departments' => [], 'heads' => [], 'custom' => [['id' => $kantine->id, 'name' => 'Kantine']]]));
    Notification::assertSentTimes(Admitted::class, 10);
});

test('an application goes with a member who had no account, who keeps everything', function () {
    $production = Production::factory()->create();
    $member = ProductionMember::factory()->for($production)->role(MemberRole::Department, Department::Set, isHead: true)->create(['user_id' => null, 'display_name' => 'Oma Jo']);
    $casting = Character::factory()->for($production)->create()->castings()->create(['production_member_id' => $member->id]);
    $task = $production->tasks()->create(['title' => 'Verven', 'owner_member_id' => $member->id]);
    $application = applicantFor($production, ['actor'], 'Johanna');

    $this->actingAs(directorOf($production))->post(route('productions.applications.admit', $production), [
        'applications' => [$application->id], 'roles' => ['actor'], 'member_id' => $member->id,
    ])->assertSessionHasNoErrors();

    expect($member->fresh())->user_id->toBe($application->user_id)->invite_token->toBeNull()->display_name->toBe('Oma Jo')
        ->rolesToArray()->toBe(['does' => ['actor'], 'departments' => ['set'], 'heads' => ['set'], 'custom' => []])
        ->and($casting->fresh()->production_member_id)->toBe($member->id)
        ->and($task->fresh()->owner_member_id)->toBe($member->id);
});

test('an application goes with nobody who has an account, is elsewhere, or for two at once', function () {
    $production = Production::factory()->create();
    [$first, $second] = [applicantFor($production), applicantFor($production)];
    $withAccount = ProductionMember::factory()->for($production)->create();
    $elsewhere = ProductionMember::factory()->create(['user_id' => null]);
    $free = ProductionMember::factory()->for($production)->create(['user_id' => null]);
    $this->actingAs(directorOf($production));

    foreach ([[[$first->id], $withAccount], [[$first->id], $elsewhere], [[$first->id, $second->id], $free]] as [$ids, $member]) {
        $this->post(route('productions.applications.admit', $production), ['applications' => $ids, 'roles' => ['actor'], 'member_id' => $member->id])
            ->assertSessionHasErrors('member_id');
    }
});

test('nobody is let in without something to do, twice, or from elsewhere', function () {
    $production = Production::factory()->create();
    $application = applicantFor($production);
    $other = applicantFor(Production::factory()->create());
    $withdrawn = applicantFor($production);
    $withdrawn->decide(ApplicationStatus::Withdrawn);
    $this->actingAs(directorOf($production));
    $url = route('productions.applications.admit', $production);

    $this->post($url, ['applications' => [$application->id]])->assertSessionHasErrors('roles');
    $this->post($url, ['applications' => [$other->id], 'roles' => ['actor']])->assertSessionHasErrors('applications.0');
    $this->post($url, ['applications' => [$withdrawn->id], 'roles' => ['actor']])->assertSessionHasNoErrors();
    expect($production->memberFor($withdrawn->user))->toBeNull();

    $this->post($url, ['applications' => [$application->id], 'roles' => ['actor']]);
    $this->post($url, ['applications' => [$application->id], 'roles' => ['admin']]);
    expect($production->members()->where('user_id', $application->user_id)->count())->toBe(1)
        ->and($production->memberFor($application->user)->canManageMembers())->toBeFalse();
});

test('who is declined hears nothing and sees nothing', function () {
    $production = Production::factory()->create();
    $application = applicantFor($production);

    $this->actingAs(directorOf($production))->post(route('productions.applications.decline', [$production, $application]))->assertRedirect();

    expect($application->refresh()->status)->toBe(ApplicationStatus::Declined);
    Notification::assertNothingSent();
    $this->actingAs($application->user)->get(route('productions.show', $production))->assertNotFound();
    $this->get(route('productions.index'))->assertInertia(fn ($page) => $page->has('applications', 0));
});
