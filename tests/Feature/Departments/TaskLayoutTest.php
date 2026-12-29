<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\WorkDue;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    $this->travelTo('2027-03-12 12:00');
    $this->production = Production::factory()->create();
    $this->person = fn (MemberRole $role, ?Department $department = null, bool $isHead = false) => ProductionMember::factory()
        ->for($this->production)->role($role, $department, isHead: $isHead)->create();
    $this->director = ($this->person)(MemberRole::Director);
    $this->save = fn (string $what, array $rows, array $removed = []) => $this->actingAs($this->director->user)
        ->put(route("productions.tasks.{$what}", $this->production), ['rows' => $rows, 'removed' => $removed]);
    $this->list = fn (ProductionMember $member, array $query = []) => $this->actingAs($member->user)
        ->get(route('productions.tasks.index', [$this->production, 'view' => 'list', ...$query]))->assertOk()->inertiaProps();
});

test('the director names the periods and moves twenty tasks at once', function () {
    ($this->save)('periods', [['name' => 'Los'], ['name' => 'Later', 'start_date' => '2027-04-01', 'end_date' => '2027-04-30'], ['name' => 'Eerst', 'start_date' => '2027-01-01', 'end_date' => '2027-03-31']])->assertSessionHasNoErrors();
    expect($this->production->taskPeriods()->pluck('name')->all())->toBe(['Eerst', 'Later', 'Los']);

    $tasks = $this->production->tasks()->createMany(array_map(fn (int $number) => ['title' => "Taak {$number}"], range(1, 20)));
    $elsewhere = Production::factory()->create()->tasks()->create(['title' => 'Van een ander']);
    $period = $this->production->taskPeriods()->firstWhere('name', 'Later');
    $this->put(route('productions.tasks.assign', $this->production), ['tasks' => [...$tasks->modelKeys(), $elsewhere->id], 'task_period_id' => $period->id])->assertSessionHasNoErrors();

    expect($this->production->tasks()->where('task_period_id', $period->id)->count())->toBe(20)
        ->and($elsewhere->refresh()->task_period_id)->toBeNull();
});

test('names can trade places, are there once, and what is removed leaves its tasks', function () {
    ($this->save)('groups', [['name' => 'Randzaken'], ['name' => 'Toneel']]);
    [$first, $second] = $this->production->taskGroups()->get()->all();
    $task = $this->production->tasks()->create(['title' => 'Bar', 'task_group_id' => $first->id]);

    ($this->save)('groups', [['id' => $second->id, 'name' => 'Randzaken'], ['id' => $first->id, 'name' => 'Toneel']])->assertSessionHasNoErrors();
    expect($this->production->taskGroups()->pluck('name', 'id')->all())->toBe([$second->id => 'Randzaken', $first->id => 'Toneel']);

    ($this->save)('groups', [['name' => ' toneel ']])->assertSessionHasErrors('rows');
    ($this->save)('groups', [], [$first->id])->assertSessionHasNoErrors();
    expect($task->refresh()->task_group_id)->toBeNull()->and($this->production->taskGroups()->count())->toBe(1);
});

test('a period does not end before it begins', function () {
    ($this->save)('periods', [['name' => 'Om', 'start_date' => '2027-04-01', 'end_date' => '2027-03-01']])->assertSessionHasErrors('rows.0.end_date');
});

test('a task is of a department or of a group, and the last choice counts', function () {
    $group = $this->production->taskGroups()->create(['name' => 'Kaartverkoop']);
    $task = $this->production->tasks()->create(['title' => 'Posters', 'department' => Department::Set]);
    $this->actingAs($this->director->user);
    $save = fn (array $data) => $this->patch(route('productions.tasks.update', [$this->production, $task]), $data)->assertSessionHasNoErrors();

    $save(['department' => 'set', 'task_group_id' => $group->id]);
    expect($task->refresh())->department->toBeNull()->task_group_id->toBe($group->id);
    $save(['department' => 'set', 'task_group_id' => '']);
    expect($task->refresh())->department->toBe(Department::Set)->task_group_id->toBeNull();
});

test('the list has everything that the board has', function () {
    $this->production->props()->create(['name' => 'Lamp']);
    foreach (range(1, 25) as $number) {
        $this->production->tasks()->create(['title' => "Klaar {$number}", 'status' => 'done']);
    }
    $group = $this->production->taskGroups()->create(['name' => 'Bar']);
    $this->production->tasks()->create(['title' => 'Glazen', 'task_group_id' => $group->id]);

    $page = ($this->list)($this->director);
    expect($page['list'])->toHaveCount(27)->and($page['counts']['total'])->toBe(27)->and($page['columns'])->toBeNull()
        ->and(array_column(($this->list)($this->director, ['group' => $group->id])['list'], 'title'))->toBe(['Glazen']);
});

test('the device remembers what it showed', function () {
    $url = route('productions.tasks.index', $this->production);
    $this->actingAs($this->director->user)->get("{$url}?view=list")->assertCookie('tasks_view', 'list');
    $this->withCookie('tasks_view', 'list')->get($url)->assertInertia(fn ($page) => $page->where('columns', null)->has('list'));
    $this->withCookie('tasks_view', 'list')->get("{$url}?view=board")->assertInertia(fn ($page) => $page->has('columns')->where('list', null));
});

test('without a deadline of its own the end of the period counts, also for the reminder', function () {
    Notification::fake();
    $period = $this->production->taskPeriods()->create(['name' => 'Eerst', 'end_date' => '2027-03-11']);
    $owner = ($this->person)(MemberRole::Actor);
    $this->production->tasks()->create(['title' => 'Van de periode', 'task_period_id' => $period->id, 'owner_member_id' => $owner->id]);
    $this->production->tasks()->create(['title' => 'Eigen dag', 'task_period_id' => $period->id, 'due_date' => '2027-05-01', 'owner_member_id' => $owner->id]);

    [$first, $second] = ($this->list)($this->director)['list'];
    expect($first)->toMatchArray(['title' => 'Van de periode', 'due_date' => null, 'deadline' => '2027-03-11', 'is_late' => true])
        ->and($second)->toMatchArray(['deadline' => '2027-05-01', 'is_late' => false]);

    $this->artisan('work:remind');
    Notification::assertSentTo($owner->user, WorkDue::class, fn (WorkDue $notice) => array_column($notice->text()->items, 'title') === ['Van de periode']);
});

test('only the director divides the work', function () {
    $group = $this->production->taskGroups()->create(['name' => 'Bar']);
    $head = ($this->person)(MemberRole::Department, Department::Set, true);
    $task = $this->production->tasks()->create(['title' => 'Glazen', 'task_group_id' => $group->id, 'owner_member_id' => $head->id]);
    $this->actingAs($head->user);

    foreach (['groups', 'periods', 'assign'] as $what) {
        $this->put(route("productions.tasks.{$what}", $this->production), ['rows' => [], 'tasks' => [$task->id], 'task_period_id' => null])->assertForbidden();
    }

    // Keeps the own task where it is, and puts nothing new there.
    $this->patch(route('productions.tasks.update', [$this->production, $task]), ['title' => 'Kopjes', 'department' => '', 'task_group_id' => $group->id, 'instructions' => 'Voorzichtig'])->assertSessionHasNoErrors();
    expect($task->refresh())->title->toBe('Kopjes')->instructions->toBe('Voorzichtig')->task_group_id->toBe($group->id);
    $this->post(route('productions.tasks.store', $this->production), ['title' => 'Nieuw', 'task_group_id' => $group->id])->assertSessionHasErrors('task_group_id');
});

test('groups and periods of another production are not to be chosen', function () {
    $other = Production::factory()->create();
    $this->actingAs($this->director->user)->post(route('productions.tasks.store', $this->production), [
        'title' => 'Fout', 'task_group_id' => $other->taskGroups()->create(['name' => 'A'])->id, 'task_period_id' => $other->taskPeriods()->create(['name' => 'B'])->id,
    ])->assertSessionHasErrors(['task_group_id', 'task_period_id']);
});

test('a closed production keeps its groups and periods', function () {
    $this->production->forceFill(['closed_at' => now()])->save();

    foreach (['groups', 'periods', 'assign'] as $what) {
        $this->actingAs($this->director->user)->put(route("productions.tasks.{$what}", $this->production), ['rows' => []])->assertForbidden();
    }
});
