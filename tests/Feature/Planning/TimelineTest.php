<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\TimelineProgress;

beforeEach(function () {
    $this->travelTo('2026-11-09 12:00');
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->actingAs($this->director->user);
});

function timelinePeriod(array $with = []): array
{
    return ['name' => 'Schrijven', 'start_date' => '2026-09-01', 'end_date' => '2026-11-15', 'progress_source' => 'none', ...$with];
}

/** The status and the words beside the bar. */
function timelineProgress(array $with): array
{
    $period = test()->production->timelinePeriods()->create(timelinePeriod($with));
    $progress = (new TimelineProgress(test()->production))->of($period);

    return [$progress['label'], $progress['status']];
}

function plannedEvent(string $kind, string $date, string $status = 'published'): void
{
    test()->production->events()->create(['kind' => $kind, 'date' => $date, 'start_time' => '19:30', 'end_time' => '21:30', 'status' => $status]);
}

test('writing is behind: ten of fourteen scenes with most of the time gone', function () {
    foreach (range(1, 14) as $number) {
        $this->production->scenes()->create(['number' => (string) $number, 'title' => "Scène {$number}", 'status' => $number <= 7 ? 'written' : ($number <= 10 ? 'processed' : 'sketch')]);
    }

    expect(timelineProgress(['progress_source' => 'scenes_written']))->toBe(['10 van 14 scènes', 'behind']);
});

test('the rehearsals keep up: six of eighteen dates are planned', function () {
    $round = $this->production->availabilityRounds()->create(['title' => 'Najaar', 'deadline' => '2026-10-15']);

    foreach (range(0, 17) as $index) {
        $date = now()->parse('2026-10-20')->addDays($index * 3)->toDateString();
        $round->dates()->create(['date' => $date, 'start_time' => '19:30', 'end_time' => '21:30', 'kind' => 'rehearsal']);
        $index < 6 && plannedEvent('rehearsal', $date);
        // A draft is no plan yet, and another kind belongs to another period.
        $index === 6 && plannedEvent('rehearsal', $date, 'draft');
        $index === 7 && plannedEvent('build_day', $date);
    }
    $round->dates()->create(['date' => '2026-12-22', 'start_time' => '19:30', 'end_time' => '21:30', 'kind' => 'performance']);

    expect(timelineProgress(['start_date' => '2026-10-20', 'end_date' => '2026-12-12', 'progress_source' => 'dates_planned', 'event_kinds' => ['rehearsal']]))
        ->toBe(['6 van 18 data gepland', 'on_track']);
});

test('props, a count by hand and the performances', function () {
    foreach (['ready', 'ready', 'ordered'] as $index => $status) {
        $this->production->props()->create(['name' => "Rekwisiet {$index}", 'status' => $status]);
    }
    plannedEvent('performance', '2026-12-22');
    plannedEvent('performance', '2026-12-23');
    plannedEvent('dress_rehearsal', '2026-12-19');

    expect(timelineProgress(['progress_source' => 'department_work', 'department' => 'props', 'start_date' => '2026-10-01', 'end_date' => '2026-12-05']))->toBe(['2 van 3 klaar', 'on_track'])
        ->and(timelineProgress(['progress_source' => 'manual', 'manual_done' => 5, 'manual_total' => 18, 'manual_unit' => 'looks', 'start_date' => '2026-10-15', 'end_date' => '2026-12-12']))->toBe(['5 van 18 looks', 'behind'])
        ->and(timelineProgress(['start_date' => '2026-12-12', 'end_date' => '2026-12-23', 'event_kinds' => ['dress_rehearsal', 'performance']]))->toBe(['2 voorstellingen', 'not_started'])
        // Begun, and nothing to compare with.
        ->and(timelineProgress([]))->toBe([null, null])
        ->and(timelineProgress(['progress_source' => 'scenes_written']))->toBe(['0 van 0 scènes', null]);
});

test('more than fifteen points behind is behind', function (int $done, string $status) {
    // Half of the time has passed.
    expect(timelineProgress(['start_date' => '2026-11-04', 'end_date' => '2026-11-14', 'progress_source' => 'manual', 'manual_done' => $done, 'manual_total' => 100])[1])->toBe($status);
})->with([[35, 'on_track'], [34, 'behind'], [100, 'on_track'], [0, 'behind']]);

test('a period that is over has to be done', function () {
    $over = ['start_date' => '2026-10-01', 'end_date' => '2026-10-31', 'progress_source' => 'manual', 'manual_total' => 10];

    expect(timelineProgress([...$over, 'manual_done' => 10])[1])->toBe('on_track')
        ->and(timelineProgress([...$over, 'manual_done' => 8])[1])->toBe('behind')
        ->and(timelineProgress([...$over, 'start_date' => '2026-11-09', 'end_date' => '2026-11-09', 'manual_done' => 0])[1])->toBe('behind');
});

test('the director keeps the periods and milestones', function () {
    $route = fn (string $name, mixed ...$more) => route("productions.planning.{$name}", [$this->production, ...$more]);
    $this->post($route('periods.store'), timelinePeriod(['event_kinds' => ['rehearsal']]))->assertSessionHasNoErrors();
    $this->post($route('periods.store'), timelinePeriod(['name' => 'Band', 'progress_source' => 'manual', 'manual_done' => 5, 'manual_total' => 8, 'manual_unit' => 'nummers']))->assertSessionHasNoErrors();
    $this->post($route('milestones.store'), ['name' => 'Script vast', 'date' => '2026-11-15'])->assertSessionHasNoErrors();
    [$writing, $band] = $this->production->timelinePeriods()->get();

    $this->put($route('periods.move', $band), ['by' => -1]);
    $this->put($route('periods.move', $band), ['by' => -1]);
    // Without a count by hand its numbers go.
    $this->put($route('periods.update', $band), timelinePeriod(['name' => 'De band', 'manual_done' => 5]))->assertSessionHasNoErrors();
    $this->get($route('timeline'))->assertInertia(fn ($page) => $page
        ->where('today', '2026-11-09')
        ->where('periods.0.name', 'De band')->where('periods.0.manual_done', null)
        ->where('periods.1.event_kinds', ['rehearsal'])
        ->where('milestones.0.name', 'Script vast'));

    $this->post($route('periods.store'), timelinePeriod(['end_date' => '2026-08-01', 'progress_source' => 'manual', 'manual_done' => 9, 'manual_total' => 8]))->assertSessionHasErrors(['end_date', 'manual_done']);
    $this->delete($route('periods.destroy', $writing));
    $this->delete($route('milestones.destroy', $this->production->milestones()->sole()));
    expect($this->production->timelinePeriods()->count())->toBe(1)->and($this->production->milestones()->count())->toBe(0);
});

test('a head looks, a player does not', function () {
    $period = $this->production->timelinePeriods()->create(timelinePeriod());
    $head = ProductionMember::factory()->for($this->production)->departmentHead(Department::Set)->create();
    $player = ProductionMember::factory()->for($this->production)->create();
    $timeline = route('productions.planning.timeline', $this->production);
    $update = route('productions.planning.periods.update', [$this->production, $period]);

    $this->actingAs($head->user)->get($timeline)->assertOk();
    $this->put($update, timelinePeriod())->assertForbidden();
    $this->actingAs($player->user)->get($timeline)->assertForbidden();
    $this->put($update, timelinePeriod())->assertForbidden();
});

test('a period of another production stays out of reach', function () {
    $period = Production::factory()->create()->timelinePeriods()->create(timelinePeriod());

    $this->delete(route('productions.planning.periods.destroy', [$this->production, $period]))->assertNotFound();
});
