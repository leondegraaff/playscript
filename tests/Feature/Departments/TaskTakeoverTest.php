<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->old = Production::factory()->create(['name' => 'Toen']);
    $this->new = Production::factory()->create(['name' => 'Nu']);
    $this->person = fn (Production $production, MemberRole $role, ?User $user = null, ?Department $department = null) => ProductionMember::factory()
        ->for($production)->for($user ?? User::factory()->create())->role($role, $department)->create();
    $this->person->call($this, $this->old, MemberRole::Director, $this->user);
    $this->director = ($this->person)($this->new, MemberRole::Director, $this->user);
    $this->look = fn (array $query = []) => $this->actingAs($this->user)->get(route('productions.tasks.take-over.create', [$this->new, 'source' => $this->old->slug, ...$query]));
    $this->take = fn (array $ids, array $data = []) => $this->actingAs($this->user)->post(route('productions.tasks.take-over.store', $this->new), ['source' => $this->old->slug, 'tasks' => $ids, ...$data]);
    $this->old->forceFill(['premiere_on' => '2026-04-17'])->save();
});

test('sixty tasks come along at once, without an owner and without a message', function () {
    Queue::fake();
    Notification::fake();
    $owner = ($this->person)($this->old, MemberRole::Actor);
    $again = ($this->person)($this->new, MemberRole::Actor, $owner->user);
    $group = $this->old->taskGroups()->create(['name' => 'Kaartverkoop']);
    $this->new->taskGroups()->create(['name' => 'kaartverkoop ']);
    $period = $this->old->taskPeriods()->create(['name' => 'Regelen', 'start_date' => '2026-02-01', 'end_date' => '2026-03-31']);
    $kept = $this->old->taskPeriods()->create(['name' => 'Laatste week', 'start_date' => '2026-04-10', 'end_date' => '2026-04-17']);
    $this->new->taskPeriods()->create(['name' => 'Laatste week', 'start_date' => '2027-01-01', 'end_date' => '2027-01-02']);
    $tasks = $this->old->tasks()->createMany(array_map(fn (int $number) => [
        'title' => "Taak {$number}", 'task_group_id' => $group->id, 'task_period_id' => $number % 2 ? $period->id : $kept->id,
        'due_date' => '2026-03-17', 'status' => 'done', 'cost_cents' => 500, 'note' => 'Drukker was laat', 'instructions' => 'Op tijd bellen', 'owner_member_id' => $owner->id,
    ], range(1, 60)));

    ($this->take)($tasks->modelKeys(), ['to' => '2027-04-16'])->assertRedirect(route('productions.tasks.index', [$this->new, 'view' => 'list']));

    $made = $this->new->tasks()->with(['group', 'period'])->get();
    expect($made)->toHaveCount(60)
        ->and($made->first())->owner_member_id->toBeNull()->cost_cents->toBeNull()->note->toBeNull()
        ->due_date->toBe('2027-03-16')->instructions->toBe('Op tijd bellen')
        ->previous_owner->toBe($owner->display_name)->previous_note->toBe('Drukker was laat')
        ->and($made->first()->status->value)->toBe('todo')
        ->and($this->new->taskGroups()->count())->toBe(1)
        ->and($this->new->taskPeriods()->get()->map->only('name', 'start_date', 'end_date')->all())->toBe([
            ['name' => 'Laatste week', 'start_date' => '2027-01-01', 'end_date' => '2027-01-02'],
            ['name' => 'Regelen', 'start_date' => '2027-01-31', 'end_date' => '2027-03-30'],
        ])
        ->and($this->new->refresh()->premiere_on)->toBe('2027-04-16');
    Queue::assertNothingPushed();
    Notification::assertNothingSent();

    // Who did it comes first, and only whoever has it to do reads about it.
    $card = fn (User $user) => $this->actingAs($user)->get(route('productions.tasks.index', [$this->new, 'view' => 'list']))->inertiaProps('list.0');
    expect($card($this->user)['previous'])->toBe(['owner' => $owner->display_name, 'note' => 'Drukker was laat', 'member_id' => $again->id])
        ->and($card($again->user)['previous'])->toBeNull();
    $made->first()->setHelpers([$again->id]);
    expect($card($again->user)['previous']['note'])->toBe('Drukker was laat');

    $owner->user->delete();
    expect($made->first()->refresh())->previous_owner->toBeNull()->previous_user_id->toBeNull()->previous_note->toBe('Drukker was laat');
});

test('only a director of the old production gets to it, also when it is over', function () {
    $task = $this->old->tasks()->create(['title' => 'Bar']);
    $this->old->forceFill(['closed_at' => now()])->save();
    ($this->look)()->assertOk()->assertInertia(fn ($page) => $page->has('rows', 1)->has('sources', 1));

    $strange = Production::factory()->create();
    ($this->person)($strange, MemberRole::Actor, $this->user);
    foreach ([$strange, Production::factory()->create()] as $other) {
        $this->get(route('productions.tasks.take-over.create', [$this->new, 'source' => $other->slug]))->assertNotFound();
        $this->post(route('productions.tasks.take-over.store', $this->new), ['source' => $other->slug, 'tasks' => [$task->id]])->assertNotFound();
    }

    $actor = ($this->person)($this->new, MemberRole::Actor);
    $this->actingAs($actor->user)->get(route('productions.tasks.take-over.create', $this->new))->assertForbidden();
    expect($this->new->tasks()->count())->toBe(0);
});

test('a task of another production does not come along', function () {
    $other = Production::factory()->create()->tasks()->create(['title' => 'Geheim']);
    ($this->take)([$other->id]);
    expect($this->new->tasks()->count())->toBe(0);
});

test('what is there already and what came from a remark is marked', function () {
    $this->new->tasks()->create(['title' => 'bar']);
    $this->old->tasks()->create(['title' => 'Bar']);
    $remark = $this->old->tasks()->create(['title' => 'Stoel piept', 'department' => Department::Set]);
    $scene = Scene::factory()->for($this->old)->create();
    $scene->comments()->create(['block_uid' => (string) Str::uuid(), 'body' => 'Stoel piept', 'author' => 'Regie', 'task_id' => $remark->id]);

    ($this->look)()->assertInertia(fn ($page) => $page
        ->where('rows.0.is_known', true)->where('rows.0.is_remark', false)
        ->where('rows.1.is_known', false)->where('rows.1.is_remark', true));
});

test('without both premieres the deadlines stay open', function () {
    $task = $this->old->tasks()->create(['title' => 'Bar', 'due_date' => '2026-04-01']);
    ($this->look)()->assertInertia(fn ($page) => $page->where('rows.0.new_date', null)->where('from.is_known', true)->where('to.is_known', false));
    ($this->look)(['to' => '2027-04-18'])->assertInertia(fn ($page) => $page->where('rows.0.new_date', '2027-04-02'));
    ($this->take)([$task->id]);

    expect($this->new->tasks()->sole()->due_date)->toBeNull()->and($this->new->refresh()->premiere_on)->toBeNull();
});
