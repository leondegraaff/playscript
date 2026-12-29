<?php

use App\Enums\EventKind;
use App\Enums\EventStatus;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\Premiere;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->show = fn (string $date, EventKind $kind = EventKind::Performance, EventStatus $status = EventStatus::Published) => $this->production->events()
        ->create(['kind' => $kind, 'date' => $date, 'start_time' => '20:00', 'end_time' => '22:30', 'status' => $status]);
    $this->answer = fn (bool $moves, string $from = '2027-04-16', string $to = '2027-04-23') => $this->put(
        route('productions.tasks.premiere', $this->production), compact('from', 'to', 'moves'),
    );
    $this->change = fn () => Premiere::change($this->production->refresh());
    $this->actingAs($this->director->user);
});

test('a performance that moves a week changes no deadline before the click', function () {
    $event = ($this->show)('2027-04-16');
    expect($this->production->refresh()->premiere_on)->toBe('2027-04-16');
    $open = $this->production->tasks()->create(['title' => 'Posters', 'due_date' => '2027-03-16']);
    $done = $this->production->tasks()->create(['title' => 'Zaal', 'due_date' => '2027-01-10', 'status' => 'done']);
    $prop = $this->production->props()->create(['name' => 'Lamp', 'due_date' => '2027-03-01']);
    $period = $this->production->taskPeriods()->create(['name' => 'Regelen', 'start_date' => '2027-02-25', 'end_date' => '2027-03-31']);
    $loose = $this->production->taskPeriods()->create(['name' => 'Los']);

    $event->update(['date' => '2027-04-23']);
    expect($open->refresh()->due_date)->toBe('2027-03-16')->and($period->refresh()->end_date)->toBe('2027-03-31');
    $change = ['from' => '2027-04-16', 'to' => '2027-04-23', 'deadlines' => 1, 'periods' => 1];
    $this->get(route('productions.tasks.index', $this->production))->assertInertia(fn ($page) => $page->where('premiereChange', $change)->where('premiere', '2027-04-23'));

    ($this->answer)(true)->assertRedirect();
    // A second click is one time too many.
    ($this->answer)(true)->assertRedirect();
    expect($open->refresh()->due_date)->toBe('2027-03-23')
        ->and($done->refresh()->due_date)->toBe('2027-01-10')
        ->and($prop->refresh()->due_date)->toBe('2027-03-01')
        ->and($period->refresh()->only('start_date', 'end_date'))->toBe(['start_date' => '2027-03-04', 'end_date' => '2027-04-07'])
        ->and($loose->refresh()->start_date)->toBeNull()
        ->and(($this->change)())->toBeNull();
});

test('the director can leave everything where it is', function () {
    $event = ($this->show)('2027-04-16');
    $task = $this->production->tasks()->create(['title' => 'Posters', 'due_date' => '2027-03-16']);
    $event->update(['date' => '2027-04-23']);
    ($this->answer)(false);

    expect($task->refresh()->due_date)->toBe('2027-03-16')->and(($this->change)())->toBeNull();
});

test('a day that changed again meanwhile moves nothing', function () {
    $event = ($this->show)('2027-04-16');
    $task = $this->production->tasks()->create(['title' => 'Posters', 'due_date' => '2027-03-16']);
    $event->update(['date' => '2027-04-30']);
    ($this->answer)(true);

    expect($task->refresh()->due_date)->toBe('2027-03-16')->and(($this->change)()['to'])->toBe('2027-04-30');
});

test('only a performance that everyone knows of is a premiere', function () {
    ($this->show)('2027-04-01', EventKind::RunThrough);
    ($this->show)('2027-04-02', EventKind::DressRehearsal);
    $draft = ($this->show)('2027-04-10', status: EventStatus::Draft);
    expect(Premiere::date($this->production->refresh()))->toBeNull();

    $draft->update(['status' => EventStatus::Published]);
    ($this->show)('2027-04-17');
    expect(Premiere::date($this->production->refresh()))->toBe('2027-04-10');
});

test('a performance that is taken away brings back the day that was counted from', function () {
    $event = ($this->show)('2027-04-16');
    $this->production->tasks()->create(['title' => 'Posters', 'due_date' => '2027-03-16']);
    $event->delete();

    expect(Premiere::date($this->production->refresh()))->toBe('2027-04-16')->and(($this->change)())->toBeNull();
});

test('nobody else is asked or may answer', function () {
    $event = ($this->show)('2027-04-16');
    $this->production->tasks()->create(['title' => 'Posters', 'due_date' => '2027-03-16']);
    $event->update(['date' => '2027-04-23']);
    $this->actingAs(ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create()->user);

    $this->get(route('productions.tasks.index', $this->production))->assertInertia(fn ($page) => $page->where('premiereChange', null));
    ($this->answer)(true)->assertForbidden();
});
