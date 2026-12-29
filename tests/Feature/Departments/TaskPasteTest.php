<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Jobs\SendAssignments;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->person = fn (MemberRole $role) => ProductionMember::factory()->for($this->production)->role($role)->create();
    $this->director = ($this->person)(MemberRole::Director);
    $this->paste = fn (array $tasks, array $periods = []) => $this->actingAs($this->director->user)
        ->post(route('productions.tasks.paste.store', $this->production), ['tasks' => $tasks, 'periods' => $periods]);
});

test('what was ticked becomes tasks, with its groups and periods', function () {
    Queue::fake();
    $owner = ($this->person)(MemberRole::Actor);
    $known = $this->production->taskPeriods()->create(['name' => 'Periode 1', 'end_date' => '2027-01-31']);

    ($this->paste)([
        ['title' => 'Affiches', 'group' => 'Kaartverkoop', 'period' => 'periode 1', 'due_date' => '2027-03-12', 'owner_member_id' => $owner->id, 'instructions' => "Eerst\nbellen"],
        ['title' => 'Kassa', 'group' => 'kaartverkoop', 'period' => 'Laat', 'previous_owner' => 'Pim', 'previous_note' => 'Wisselgeld'],
        ['title' => 'Doek', 'department' => 'set'],
    ], [['name' => 'Laat', 'start_date' => '2027-04-01', 'end_date' => '']])->assertSessionHasNoErrors()->assertRedirect();

    [$first, $second, $third] = $this->production->tasks()->with(['group', 'period'])->get()->all();
    expect($this->production->taskGroups()->count())->toBe(1)
        ->and($first)->task_period_id->toBe($known->id)->owner_member_id->toBe($owner->id)->instructions->toBe("Eerst\nbellen")
        ->and($second)->previous_owner->toBe('Pim')->previous_note->toBe('Wisselgeld')->owner_member_id->toBeNull()
        ->and($second->period->start_date)->toBe('2027-04-01')
        ->and($third)->department->toBe(Department::Set)->task_group_id->toBeNull();
    Queue::assertPushed(SendAssignments::class, 1);
});

test('one that is wrong keeps all of them out', function (array $task) {
    ($this->paste)([['title' => 'Goed'], ['title' => 'Fout', ...$task]])->assertSessionHasErrors();
    expect($this->production->tasks()->count())->toBe(0)->and($this->production->taskGroups()->count())->toBe(0);
})->with([
    'a member of elsewhere' => fn () => ['owner_member_id' => ProductionMember::factory()->create()->id],
    'no date' => [['due_date' => 'eind maart']],
    'no title' => [['title' => '']],
]);

test('no more than three hundred at once', function () {
    ($this->paste)(array_fill(0, 301, ['title' => 'x']))->assertSessionHasErrors('tasks');
});

test('it is for the director', function () {
    $this->actingAs(($this->person)(MemberRole::Actor)->user);
    $this->get(route('productions.tasks.paste.create', $this->production))->assertForbidden();
    $this->post(route('productions.tasks.paste.store', $this->production), ['tasks' => [['title' => 'x']], 'periods' => []])->assertForbidden();
    $this->actingAs($this->director->user)->get(route('productions.tasks.paste.create', $this->production))->assertOk();
});
