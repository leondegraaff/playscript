<?php

use App\Console\Commands\RemindOfWork;
use App\Enums\Acquire;
use App\Enums\Department;
use App\Enums\LookItemStatus;
use App\Enums\MemberRole;
use App\Enums\PropStatus;
use App\Enums\SetElementStatus;
use App\Jobs\SendAssignments;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\WorkAssignment;
use App\Notifications\WorkAssigned;
use App\Notifications\WorkDue;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->travelTo('2026-11-14 12:00');
    Notification::fake();
    $this->production = Production::factory()->create();
    $person = fn (string $name, MemberRole $role, ?Department $department = null) => ProductionMember::factory()
        ->for($this->production)->role($role, $department)->create(['display_name' => $name]);
    $this->director = $person('Regie', MemberRole::Director);
    $this->stijn = $person('Stijn', MemberRole::Department, Department::Set);
    $this->stijn->setRoles([], $this->stijn->departments(), $this->stijn->departments());
    $this->ruth = $person('Ruth', MemberRole::Actor);
    $this->selma = $person('Selma', MemberRole::Actor);
    $this->look = Casting::query()->create([
        'character_id' => Character::factory()->for($this->production)->create(['name' => 'Annabel'])->id,
        'production_member_id' => $this->ruth->id,
    ])->look;
});

function overview(ProductionMember $member): array
{
    return test()->actingAs($member->user)->get(route('productions.departments.index', test()->production))->assertOk()->inertiaProps();
}

function dueWork(): void
{
    $production = test()->production;
    $production->props()->create(['name' => 'Platen', 'due_date' => '2026-11-10', 'cost_cents' => 3875, 'owner_member_id' => test()->selma->id]);
    $production->props()->create(['name' => 'Sleutelbos', 'due_date' => '2026-11-28']);
    $production->props()->create(['name' => 'Doos', 'status' => PropStatus::Found]);
    $production->props()->create(['name' => 'Brief']);
    $production->props()->create(['name' => 'Lamp', 'status' => PropStatus::Ready]);
    $production->setElements()->create(['name' => 'Bar', 'status' => SetElementStatus::Ready, 'cost_cents' => 21200]);
    test()->look->items()->create(['name' => 'Pruik', 'cost_cents' => 2495, 'owner_member_id' => test()->ruth->id]);
    $production->tasks()->create(['title' => 'Algemeen', 'cost_cents' => 100, 'owner_member_id' => test()->selma->id]);
}

test('each department has its progress, its costs and what comes first', function () {
    dueWork();

    [$wardrobe, $set, $props, $tech] = overview($this->director)['cards'];
    expect($props)->toMatchArray(['department' => 'props', 'done' => 1, 'total' => 5, 'cost_cents' => 3875, 'heads' => ''])
        ->and(array_column($props['next'], 'title'))->toBe(['Platen', 'Sleutelbos', 'Brief'])
        ->and($props['next'][0])->toMatchArray(['is_late' => true, 'owner' => 'Selma'])
        ->and($set)->toMatchArray(['done' => 1, 'total' => 1, 'cost_cents' => 21200, 'heads' => 'Stijn', 'next' => []])
        ->and($wardrobe)->toMatchArray(['done' => 0, 'total' => 1, 'cost_cents' => 2495])
        ->and($tech)->toMatchArray(['done' => 0, 'total' => 0, 'cost_cents' => 0]);
});

test('a player sees the progress, but of costs and looks only their own', function () {
    dueWork();

    [$wardrobe, $set, $props, $tech] = overview($this->selma)['cards'];
    expect($wardrobe)->toMatchArray(['total' => 1, 'cost_cents' => null, 'next' => []])
        ->and($props)->toMatchArray(['total' => 5, 'cost_cents' => 3875])
        ->and($set['cost_cents'])->toBeNull()
        ->and($tech['cost_cents'])->toBeNull();
});

test('what needs attention leads to where it is solved', function () {
    expect(overview($this->director)['attention'])->toBe([]);

    dueWork();
    $gone = $this->production->props()->create(['name' => 'Plaat']);
    foreach ([3, 4] as $number) {
        $this->travel(1)->minutes();
        $this->production->revisions()->create(['number' => $number, 'summary' => 'x', 'author' => 'Regie', 'scenes' => []]);
    }
    $gone->forceFill(['orphaned_at' => now()])->save();
    $this->travel(1)->minutes();
    $this->production->revisions()->create(['number' => 5, 'summary' => 'x', 'author' => 'Regie', 'scenes' => []]);

    expect(overview($this->director)['attention'])->toBe([
        ['kind' => 'orphaned', 'text' => 'Plaat', 'revision' => 4, 'url' => route('productions.props.index', [$this->production, 'open' => $gone->id], false)],
        ['kind' => 'unowned', 'count' => 3, 'url' => route('productions.tasks.index', [$this->production, 'only' => 'unowned'], false)],
        ['kind' => 'late', 'count' => 1, 'url' => route('productions.tasks.index', [$this->production, 'only' => 'late'], false)],
    ]);

    $board = $this->get(route('productions.tasks.index', [$this->production, 'only' => 'late']))->inertiaProps();
    expect(array_column($board['columns']['todo']['cards'], 'title'))->toBe(['Platen'])->and($board['filter']['only'])->toBe('late');

    $dashboard = $this->get(route('productions.show', $this->production))->inertiaProps('departments');
    expect($dashboard['attention'])->toBe(5)
        ->and($dashboard['bars'][2])->toBe(['department' => 'props', 'done' => 1, 'total' => 5]);
});

test('the timeline counts the same work as the overview', function () {
    dueWork();
    $period = ['name' => 'Rekwisieten', 'start_date' => '2026-11-01', 'end_date' => '2026-12-01', 'progress_source' => 'department_work'];
    $url = route('productions.planning.periods.store', $this->production);

    $this->actingAs($this->director->user)->post($url, $period)->assertSessionHasErrors('department');
    $this->post($url, [...$period, 'department' => 'props'])->assertSessionHasNoErrors();
    $this->post($url, [...$period, 'name' => 'Kostuum', 'department' => 'wardrobe'])->assertSessionHasNoErrors();
    $this->post($url, [...$period, 'name' => 'Niets', 'progress_source' => 'none', 'department' => 'props'])->assertSessionHasNoErrors();

    $periods = $this->get(route('productions.planning.timeline', $this->production))->inertiaProps('periods');
    expect(array_map(fn (array $period) => [$period['department'], $period['progress']['label']], $periods))
        ->toBe([['props', '1 van 5 klaar'], ['wardrobe', '0 van 1 klaar'], [null, null]]);
});

test('streams that followed the props still do', function () {
    $migration = require database_path('migrations/2027_01_22_000000_add_department_work_to_timeline.php');
    $migration->down();
    $row = ['production_id' => $this->production->id, 'name' => 'x', 'start_date' => '2026-11-01', 'end_date' => '2026-12-01', 'position' => 1];
    DB::table('timeline_periods')->insert([[...$row, 'progress_source' => 'props_ready'], [...$row, 'progress_source' => 'none']]);

    $migration->up();

    expect(DB::table('timeline_periods')->orderBy('id')->get(['progress_source', 'department'])->map(fn ($row) => (array) $row)->all())
        ->toBe([['progress_source' => 'department_work', 'department' => 'props'], ['progress_source' => 'none', 'department' => null]]);
})->skip(fn () => DB::getDriverName() === 'mysql', 'MySQL commits on every change of a table.');

/** What the queue does when it is quiet. */
function assignmentsSent(ProductionMember $member): void
{
    (new SendAssignments($member, (int) WorkAssignment::query()->max('id')))->handle();
}

test('whoever is given work hears about all of it at once', function () {
    Queue::fake();
    $prop = $this->production->props()->create(['name' => 'Platen', 'due_date' => '2026-11-20']);
    $this->actingAs($this->director->user);
    $this->patch(route('productions.props.update', [$this->production, $prop]), ['name' => 'Platen', 'owner_member_id' => $this->selma->id, 'due_date' => '2026-11-20'])->assertSessionHasNoErrors();
    $first = (int) WorkAssignment::query()->max('id');
    $this->post(route('productions.tasks.store', $this->production), ['title' => 'Posters', 'owner_member_id' => $this->selma->id])->assertSessionHasNoErrors();
    // Not when nothing changed for the owner.
    $this->patch(route('productions.props.update', [$this->production, $prop]), ['name' => 'Banden', 'owner_member_id' => $this->selma->id]);
    Queue::assertPushed(SendAssignments::class, 2);

    // The first job leaves it to the last.
    (new SendAssignments($this->selma, $first))->handle();
    Notification::assertNothingSent();
    assignmentsSent($this->selma);
    assignmentsSent($this->selma);

    Notification::assertSentToTimes($this->selma->user, WorkAssigned::class, 1);
    Notification::assertSentTo($this->selma->user, function (WorkAssigned $notice) {
        $text = $notice->text();

        return $text?->subject === 'Er zijn 2 dingen voor je te doen'
            && array_column($text->items, 'title') === ['Banden', 'Posters']
            && $text->url === route('productions.tasks.mine', $this->production);
    });
});

test('whoever takes work on hears nothing, and neither does who lost it again', function () {
    Queue::fake();
    $this->actingAs($this->ruth->user)->post(route('productions.tasks.store', $this->production), ['title' => 'Tekst leren'])->assertSessionHasNoErrors();
    expect(WorkAssignment::query()->count())->toBe(0);

    $this->actingAs($this->director->user);
    $task = $this->production->tasks()->create(['title' => 'Posters', 'owner_member_id' => $this->selma->id]);
    $task->update(['owner_member_id' => $this->ruth->id]);
    // What a player brings along is given by the department.
    $this->look->items()->create(['name' => 'Sneakers', 'acquire' => Acquire::Bring]);
    expect(WorkAssignment::query()->pluck('production_member_id')->all())->toBe([$this->ruth->id, $this->ruth->id]);

    $task->delete();
    assignmentsSent($this->selma);
    assignmentsSent($this->ruth);
    Notification::assertNotSentTo($this->selma->user, WorkAssigned::class);
    Notification::assertSentTo($this->ruth->user, function (WorkAssigned $notice) {
        $text = $notice->text();

        // A player opens it at the own look.
        return $text?->subject === 'Er is iets voor je te doen'
            && $text->items === [['title' => 'Sneakers · Annabel', 'lines' => []]]
            && str_starts_with($text->url, route('productions.looks.show', [$this->production, $this->look]));
    });
});

test('deadlines are one message a day', function () {
    $own = ['owner_member_id' => $this->ruth->id];
    $this->look->items()->create(['name' => 'Pruik', 'due_date' => '2026-11-13', ...$own]);
    $this->look->items()->create(['name' => 'Jurk', 'due_date' => '2026-11-15', ...$own]);
    $this->look->items()->create(['name' => 'Hoed', 'due_date' => '2026-11-15', 'status' => LookItemStatus::Ready, ...$own]);
    $this->look->items()->create(['name' => 'Riem', 'due_date' => '2026-11-14', ...$own]);
    $this->look->items()->create(['name' => 'Schoenen', 'due_date' => '2026-11-12', ...$own]);
    $this->production->props()->create(['name' => 'Lamp', 'due_date' => '2026-11-15']);
    $this->production->props()->create(['name' => 'Weg', 'due_date' => '2026-11-15', ...$own])->forceFill(['orphaned_at' => now()])->save();

    $this->artisan(RemindOfWork::class)->assertSuccessful();
    Notification::assertCount(1);
    Notification::assertSentTo($this->ruth->user, fn (WorkDue $notice) => $notice->text()?->items === [
        ['title' => 'Pruik · Annabel', 'lines' => ['Te laat: klaar op vrijdag 13 november']],
        ['title' => 'Jurk · Annabel', 'lines' => ['Klaar op zondag 15 november']],
    ]);

    $this->production->forceFill(['closed_at' => now()])->save();
    $this->artisan(RemindOfWork::class);
    Notification::assertCount(1);
    expect(collect(app(Schedule::class)->events())->contains(fn ($event) => str_contains((string) $event->command, 'work:remind') && $event->expression === '0 9 * * *'))->toBeTrue();
});
