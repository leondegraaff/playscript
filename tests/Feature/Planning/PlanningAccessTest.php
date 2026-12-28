<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;

const OVERVIEWS = ['timeline', 'availability', 'cancellations'];

beforeEach(function () {
    $this->production = Production::factory()->create();
});

test('the overviews are for the director and the heads of departments', function (Closure $member, bool $allowed) {
    $this->actingAs($member(ProductionMember::factory()->for($this->production))->create()->user);

    $this->get(route('productions.planning.schedule', $this->production))->assertOk()
        ->assertInertia(fn ($page) => $page->component($allowed ? 'productions/planning/schedule' : 'productions/planning/my-schedule')->where('currentProduction.can.oversee_planning', $allowed));

    foreach (OVERVIEWS as $page) {
        $this->get(route("productions.planning.{$page}", $this->production))->assertStatus($allowed ? 200 : 403);
    }
})->with([
    'admin' => [fn ($member) => $member->role(MemberRole::Admin), true],
    'director' => [fn ($member) => $member->role(MemberRole::Director), true],
    'head' => [fn ($member) => $member->departmentHead(Department::Band), true],
    'department' => [fn ($member) => $member->role(MemberRole::Department, Department::Band), false],
    'writer' => [fn ($member) => $member->role(MemberRole::Writer), false],
    'actor' => [fn ($member) => $member, false],
]);

test('others do not learn that the production exists', function () {
    $this->actingAs(User::factory()->create());

    foreach (['schedule', ...OVERVIEWS] as $page) {
        $this->get(route("productions.planning.{$page}", $this->production))->assertNotFound();
    }
});
