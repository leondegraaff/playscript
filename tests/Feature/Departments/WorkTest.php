<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Enums\SetElementStatus;
use App\Enums\StatusGroup;
use App\Enums\TaskStatus;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\Scene;
use App\Support\AnnotationIndex;
use App\Support\DepartmentCosts;
use App\Support\DepartmentProgress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->travelTo('2026-11-14 12:00');
    $this->production = Production::factory()->create();
    $this->prop = Prop::factory()->for($this->production)->create(['name' => 'Sleutelbos']);
    $this->element = $this->production->setElements()->create(['name' => 'Boekenkast']);
});

function member(MemberRole $role, ?Department $department = null, bool $isHead = false): ProductionMember
{
    return ProductionMember::factory()->for(test()->production)->role($role, $department)->create(['is_department_head' => $isHead]);
}

test('the old statuses move to the new ones and nothing gets lost', function () {
    $migration = require database_path('migrations/2027_01_14_000000_add_work_fields.php');
    $owner = member(MemberRole::Actor);
    $migration->down();
    DB::table('props')->delete();
    $row = fn (string $name, string $status) => [
        'production_id' => $this->production->id, 'name' => $name, 'status' => $status,
        'location' => 'Links', 'owner_member_id' => $owner->id, 'note' => 'Voorzichtig', 'photo_path' => 'a.jpg',
    ];
    DB::table('props')->insert([$row('Lamp', 'to_arrange'), $row('Taart', 'to_make'), $row('Brief', 'ready')]);

    $migration->up();

    $props = $this->production->props()->get()->keyBy('name');
    expect($props->map(fn (Prop $prop) => [$prop->status->value, $prop->acquire?->value])->all())
        ->toEqual(['Lamp' => ['to_find', null], 'Taart' => ['to_find', 'make'], 'Brief' => ['ready', null]])
        ->and($props['Taart']->only('location', 'owner_member_id', 'note', 'photo_path'))
        ->toBe(['location' => 'Links', 'owner_member_id' => $owner->id, 'note' => 'Voorzichtig', 'photo_path' => 'a.jpg'])
        ->and($this->production->props()->create(['name' => 'Nieuw'])->fresh()->status)->toBe(PropStatus::ToFind);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'Later tables hold on to this one, and MySQL commits on every change of a table.');

test('every status is in one of three groups', function () {
    $groups = fn (array $cases) => array_map(fn ($status) => $status->group(), $cases);

    expect($groups(PropStatus::cases()))->toBe([StatusGroup::Todo, StatusGroup::Doing, StatusGroup::Doing, StatusGroup::Doing, StatusGroup::Done])
        ->and($groups(SetElementStatus::cases()))->toBe([StatusGroup::Todo, StatusGroup::Doing, StatusGroup::Doing, StatusGroup::Done])
        ->and($groups(TaskStatus::cases()))->toBe([StatusGroup::Todo, StatusGroup::Doing, StatusGroup::Done]);
});

test('late is past the deadline and not done', function (?string $due, string $status, bool $isLate) {
    $this->prop->update(['due_date' => $due, 'status' => $status]);

    expect($this->prop->fresh()->isLate())->toBe($isLate);
})->with([
    ['2026-11-13', 'ordered', true],
    ['2026-11-13', 'ready', false],
    ['2026-11-14', 'to_find', false],
    [null, 'to_find', false],
]);

test('work from the script knows its scenes', function () {
    foreach (['10', '2'] as $number) {
        $scene = Scene::factory()->for($this->production)->create(['number' => $number]);
        $scene->blocks()->create(['uid' => (string) Str::uuid(), 'type' => 'free', 'position' => 1, 'version' => 1, 'plain_text' => 'Sleutels', 'content' => [[
            'type' => 'text', 'text' => 'Sleutels',
            'marks' => [['type' => 'annotation', 'attrs' => ['id' => (string) Str::uuid(), 'kind' => 'prop', 'subjects' => [$this->prop->id], 'direction' => null, 'note' => null]]],
        ]]]);
        AnnotationIndex::rebuild($scene);
    }

    expect($this->prop->fresh()->sceneLabel())->toBe('Scène 2 en 10')->and($this->element->sceneLabel())->toBeNull();
});

test('a member of set changes scenery and no props', function () {
    $this->actingAs(member(MemberRole::Department, Department::Set)->user);
    $data = ['status' => 'in_progress', 'acquire' => 'make', 'due_date' => '2026-11-21', 'cost_cents' => 21200];

    $this->patch(route('productions.set-elements.update', [$this->production, $this->element]), ['name' => 'Boekenkast', ...$data])->assertSessionHasNoErrors();
    $this->patch(route('productions.props.update', [$this->production, $this->prop]), ['name' => 'Sleutelbos', ...$data])->assertForbidden();

    expect($this->element->fresh()->only('due_date', 'cost_cents'))->toBe(['due_date' => '2026-11-21', 'cost_cents' => 21200])
        ->and($this->element->fresh()->status)->toBe(SetElementStatus::InProgress)
        ->and($this->prop->fresh()->status)->toBe(PropStatus::ToFind);
});

test('costs are whole cents and never negative', function (mixed $cents) {
    $this->actingAs(member(MemberRole::Director)->user)
        ->patch(route('productions.props.update', [$this->production, $this->prop]), ['name' => 'Sleutelbos', 'cost_cents' => $cents])
        ->assertSessionHasErrors('cost_cents');
})->with([-1, 12.5, '6,50']);

test('a writer keeps the props but not their costs, and no costumes', function () {
    $writer = member(MemberRole::Writer);
    $url = route('productions.props.update', [$this->production, $this->prop]);

    $this->actingAs($writer->user)->patch($url, ['name' => 'Sleutelbos', 'status' => 'found'])->assertSessionHasNoErrors();
    $this->patch($url, ['name' => 'Sleutelbos', 'cost_cents' => 100])->assertSessionHasErrors('cost_cents');

    expect($writer->canManageWork(Department::Set))->toBeTrue()->and($writer->canManageWork(Department::Wardrobe))->toBeFalse();
});

test('a player changes only what is theirs', function () {
    $player = member(MemberRole::Actor);
    $own = $this->production->tasks()->create(['title' => 'Posters ophangen', 'owner_member_id' => $player->id]);
    $other = $this->production->tasks()->create(['title' => 'Bier halen']);
    $can = fn (string $ability, mixed $work) => Gate::forUser($player->user)->allows($ability, $work);

    expect($can('update', $own))->toBeTrue()->and($can('update', $other))->toBeFalse()
        ->and($can('updateStatus', $this->prop))->toBeFalse();

    // Arranging a prop is saying how far it is, not renaming it.
    $this->prop->update(['owner_member_id' => $player->id]);
    expect($can('updateStatus', $this->prop))->toBeTrue()->and($can('update', $this->prop))->toBeFalse();
});

test('a head changes the own department only, and a stranger finds nothing', function () {
    $head = member(MemberRole::Department, Department::Props, true);
    $task = $this->production->tasks()->create(['title' => 'Zaal vegen']);
    $can = fn (mixed $work) => Gate::forUser($head->user)->allows('update', $work);

    expect($can($this->prop))->toBeTrue()->and($can($this->element))->toBeFalse()->and($can($task))->toBeFalse()
        ->and(Gate::forUser(ProductionMember::factory()->create()->user)->inspect('update', $this->prop)->status())->toBe(404);
});

test('a finished task remembers since when', function () {
    $task = $this->production->tasks()->create(['title' => 'Bier halen', 'status' => 'done']);
    $this->travel(1)->days();
    $task->update(['note' => 'Twee kratten']);
    expect($task->fresh()->done_at?->toDateString())->toBe('2026-11-14');

    $task->update(['status' => 'doing']);
    expect($task->fresh()->done_at)->toBeNull();
});

test('a department counts its own work, without what is no longer in the script', function () {
    $this->prop->update(['status' => 'ready']);
    $this->production->props()->create(['name' => 'Doos', 'status' => 'found']);
    $gone = $this->production->props()->create(['name' => 'Plaat', 'status' => 'ready']);
    $gone->forceFill(['orphaned_at' => now()])->save();
    $this->production->tasks()->create(['title' => 'Lijst printen', 'department' => 'props', 'status' => 'done']);
    $this->production->tasks()->create(['title' => 'Bier halen', 'status' => 'done']);
    $progress = new DepartmentProgress($this->production);

    expect($progress->of(Department::Props))->toBe(['done' => 2, 'total' => 3])
        ->and($progress->of(Department::Set))->toBe(['done' => 0, 'total' => 1])
        ->and($progress->of(Department::Tech))->toBe(['done' => 0, 'total' => 0]);
});

test('everyone sees the costs that are theirs to see', function () {
    $player = member(MemberRole::Actor);
    $this->prop->update(['cost_cents' => 3875]);
    $this->element->update(['cost_cents' => 21200]);
    $gone = $this->production->props()->create(['name' => 'Plaat', 'cost_cents' => 650]);
    $gone->forceFill(['orphaned_at' => now()])->save();
    $this->production->tasks()->create(['title' => 'Pruik', 'department' => 'wardrobe', 'cost_cents' => 2495, 'owner_member_id' => $player->id]);
    $this->production->tasks()->create(['title' => 'Schmink', 'department' => 'wardrobe', 'cost_cents' => 1000]);
    $this->production->tasks()->create(['title' => 'Bier', 'cost_cents' => 500]);
    $seen = fn (ProductionMember $member) => (new DepartmentCosts($this->production))->seenBy($member);

    $everything = ['departments' => ['tech' => 0, 'set' => 21200, 'props' => 4525, 'band' => 0, 'wardrobe' => 3495, 'general' => 500], 'total' => 29720];

    expect($seen(member(MemberRole::Director)))->toBe($everything)
        ->and($seen(member(MemberRole::Department, Department::Tech, true)))->toBe($everything)
        ->and($seen(member(MemberRole::Department, Department::Set)))->toBe(['departments' => ['set' => 21200], 'total' => 21200])
        ->and($seen($player))->toBe(['departments' => ['wardrobe' => 2495], 'total' => 2495])
        ->and($seen(member(MemberRole::Writer)))->toBe(['departments' => [], 'total' => 0]);
});

test('the departments share one place', function () {
    $this->actingAs(member(MemberRole::Actor)->user);

    $this->get(route('productions.departments.index', $this->production))->assertOk();
    $this->get(route('productions.set.index', $this->production))->assertOk();
    $this->actingAs(ProductionMember::factory()->create()->user)->get(route('productions.departments.index', $this->production))->assertNotFound();
});
