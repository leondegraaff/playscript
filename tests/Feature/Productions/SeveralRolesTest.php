<?php

use App\Enums\AnnotationType;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\GroupType;
use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\GroupResolver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->member = fn (array $roles, array $departments = [], array $heads = []) => ProductionMember::factory()
        ->for($this->production)->does($roles, $departments, $heads)->create();
});

/**
 * Every answer about what a member may do.
 *
 * @return array<string, bool>
 */
function rightsOf(ProductionMember $member): array
{
    $rights = [
        'script' => $member->canEditScript(), 'revision' => $member->canCreateRevision(), 'members' => $member->canManageMembers(),
        'recordings' => $member->canReviewRecordings(), 'ideas' => $member->canModerateIdeas(), 'plan' => $member->canPlan(),
        'music' => $member->canManageMusic(), 'oversee' => $member->canOverseePlanning(), 'looks' => $member->canSeeLooks(), 'general' => $member->canManageWork(null),
    ];

    foreach (AnnotationType::cases() as $type) {
        $rights["annotate {$type->value}"] = $member->canAnnotate($type);
    }

    foreach (Department::cases() as $department) {
        $rights["manage {$department->value}"] = $member->canManage($department);
        $rights["costs {$department->value}"] = $member->canSeeCosts($department);
        $rights["build {$department->value}"] = $member->canPlanEvent(EventKind::BuildDay, $department);
        $rights["rehearse {$department->value}"] = $member->canPlanEvent(EventKind::Rehearsal, $department);
    }

    return $rights;
}

test('rights add up, and nothing else comes with it', function () {
    $one = [
        ...array_map(fn (MemberRole $role) => [[$role], [], []], [MemberRole::Admin, MemberRole::Director, MemberRole::Writer, MemberRole::Actor]),
        ...array_map(fn (Department $department) => [[], [$department], []], Department::cases()),
        ...array_map(fn (Department $department) => [[], [$department], [$department]], Department::cases()),
    ];
    $rights = array_map(fn (array $does) => rightsOf(($this->member)(...$does)), $one);

    foreach ($one as $i => $a) {
        foreach (array_slice($one, $i + 1, preserve_keys: true) as $j => $b) {
            $both = rightsOf(($this->member)([...$a[0], ...$b[0]], [...$a[1], ...$b[1]], [...$a[2], ...$b[2]]));
            $expected = array_map(fn (bool $x, bool $y) => $x || $y, $rights[$i], $rights[$j]);

            expect(array_values($both))->toBe($expected);
        }
    }
});

test('a player who also builds the set can do both', function () {
    $nina = ($this->member)([MemberRole::Actor], [Department::Set]);
    $this->production->characters()->create(['name' => 'Hanna', 'kind' => 'lead', 'position' => 1])->castings()->create(['production_member_id' => $nina->id]);
    $groups = new GroupResolver($this->production);

    expect($groups->members(GroupType::Cast)->pluck('id')->all())->toBe([$nina->id])
        ->and($groups->members(GroupType::Department, 'set')->pluck('id')->all())->toBe([$nina->id])
        ->and($groups->members(GroupType::Department, 'tech'))->toBeEmpty();

    $this->actingAs($nina->user)->get(route('productions.show', $this->production))->assertInertia(fn ($page) => $page
        ->where('currentProduction.member.does', ['actor'])
        ->where('currentProduction.member.departments', ['set'])
        ->where('currentProduction.can.practice', true)
        ->where('currentProduction.can.manage', ['set'])
        ->where('currentProduction.can.edit_script', false)
        ->where('currentProduction.can.plan', false));
    $this->get(route('productions.members.index', $this->production))->assertForbidden();
});

test('a head sees the answers of whoever is in that department, and of nobody else', function () {
    $head = ($this->member)([MemberRole::Actor], [Department::Set, Department::Band], [Department::Set]);

    expect($head->canSeeAnswersOf(($this->member)([MemberRole::Actor], [Department::Set])))->toBeTrue()
        ->and($head->canSeeAnswersOf(($this->member)([MemberRole::Actor])))->toBeFalse()
        // In the band as well, but not as its head.
        ->and($head->canSeeAnswersOf(($this->member)([], [Department::Band])))->toBeFalse()
        ->and($head->canPlanEvent(EventKind::BuildDay, Department::Band))->toBeFalse()
        ->and($head->canPlanEvent(EventKind::BuildDay, null))->toBeFalse();
});

test('a head of two departments plans for both, and chooses which', function () {
    $head = ($this->member)([], [Department::Set, Department::Props, Department::Band], [Department::Set, Department::Props]);
    $drafts = collect(['set', 'props', 'band'])->map(fn (string $department) => $this->production->events()->create([
        'date' => '2027-03-01', 'start_time' => '10:00', 'end_time' => '12:00', 'kind' => EventKind::BuildDay, 'status' => 'draft', 'department' => $department]));

    expect(Event::query()->seenBy($head)->pluck('id')->all())->toBe($drafts->take(2)->pluck('id')->all());
    $this->actingAs($head->user)->get(route('productions.planning.events.create', $this->production))
        ->assertInertia(fn ($page) => $page->where('departments', ['set', 'props']));
});

test('who had one role keeps exactly that one', function () {
    $migration = require database_path('migrations/2027_01_27_000000_create_role_assignments.php');
    $before = [
        'admin' => ($this->member)([MemberRole::Admin]), 'actor' => ($this->member)([MemberRole::Actor]),
        'head' => ($this->member)([], [Department::Props], [Department::Props]), 'member' => ($this->member)([], [Department::Tech]),
    ];
    $rights = array_map(rightsOf(...), $before);

    $migration->down();
    expect(Schema::hasTable('role_assignments'))->toBeFalse()
        ->and((array) DB::table('production_members')->where('id', $before['head']->id)->first(['role', 'department']))->toBe(['role' => 'department', 'department' => 'props']);

    $migration->up();
    expect(array_map(fn (ProductionMember $member) => rightsOf($member->fresh()), $before))->toBe($rights)
        ->and(DB::table('role_assignments')->count())->toBe(4);
});
