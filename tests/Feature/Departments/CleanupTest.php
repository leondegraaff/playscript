<?php

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\CleanupAudience;
use App\Enums\Department;
use App\Enums\EventKind;
use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\CleanupList;

beforeEach(function () {
    $this->production = Production::factory()->create(['name' => 'Nu']);
    $this->person = fn (MemberRole $role, string $name = 'Lid', ?Production $production = null, ?User $user = null, bool $isHead = false) => ProductionMember::factory()
        ->for($production ?? $this->production)->for($user ?? User::factory()->create())
        ->role($role, $role === MemberRole::Department ? Department::Set : null, isHead: $isHead)->create(['display_name' => $name]);
    $this->director = ($this->person)(MemberRole::Director, 'Regie');
    $this->evening = fn (string $date = '2027-04-17', ?Production $production = null, array $data = []) => ($production ?? $this->production)->events()
        ->create(['kind' => EventKind::Performance, 'date' => $date, 'start_time' => '20:00', 'end_time' => '22:30', 'status' => 'published', ...$data]);
    $this->event = ($this->evening)();
    $this->job = fn (string $title, array $data = [], ?Event $event = null) => CleanupList::add($event ?? $this->event, ['title' => $title, ...$data]);
    $this->page = fn (array $query = []) => $this->actingAs($this->director->user)->get(route('productions.cleanup.index', [$this->production, ...$query]));
});

test('the director makes the list and puts it in order', function () {
    $this->actingAs($this->director->user);
    $add = fn (array $data) => $this->post(route('productions.cleanup.store', $this->production), ['event_id' => $this->event->id, ...$data]);
    $add(['title' => 'Doeken', 'destination' => 'Zolder', 'extra' => 'Opvouwen'])->assertSessionHasNoErrors();
    $add(['title' => 'Bar']);
    $add(['title' => ''])->assertSessionHasErrors('title');
    [$first, $second] = $this->event->cleanupJobs()->get()->all();

    $order = fn (array $ids) => $this->put(route('productions.cleanup.order', $this->production), ['event_id' => $this->event->id, 'jobs' => $ids]);
    $order([$second->id, $first->id])->assertSessionHasNoErrors();
    expect(array_column(($this->page)()->inertiaProps('jobs'), 'title'))->toBe(['Bar', 'Doeken']);
    $order([$second->id])->assertSessionHasErrors('jobs');

    $this->patch(route('productions.cleanup.update', [$this->production, $first]), ['title' => 'Doeken en kleed', 'destination' => ''])->assertSessionHasNoErrors();
    expect($first->refresh())->title->toBe('Doeken en kleed')->destination->toBeNull()->extra->toBe('Opvouwen');
    $this->delete(route('productions.cleanup.destroy', [$this->production, $second]));
    expect($this->event->cleanupJobs()->count())->toBe(1);
});

test('people are named, or everybody does it', function () {
    $joost = ($this->person)(MemberRole::Actor, 'Joost');
    $marit = ($this->person)(MemberRole::Actor, 'Marit');
    $job = ($this->job)('Podium', ['audience' => 'everyone']);
    $this->actingAs($this->director->user);
    $assign = fn (int $member, bool $isOn) => $this->put(route('productions.cleanup.assign', [$this->production, $job, $member]), ['is_on' => $isOn]);

    $assign($joost->id, true);
    $assign($marit->id, true);
    $assign($marit->id, true);
    expect($job->refresh()->audience)->toBe(CleanupAudience::Members)->and($job->members()->pluck('display_name')->all())->toBe(['Joost', 'Marit']);
    $assign($joost->id, false);
    expect($job->members()->pluck('display_name')->all())->toBe(['Marit']);
    $assign(ProductionMember::factory()->create()->id, true)->assertNotFound();

    $this->patch(route('productions.cleanup.update', [$this->production, $job]), ['audience' => 'last']);
    expect($job->refresh()->audience)->toBe(CleanupAudience::Last)->and($job->members()->count())->toBe(0);
});

test('who cancelled keeps the job and stands out', function () {
    $joost = ($this->person)(MemberRole::Actor, 'Joost');
    $marit = ($this->person)(MemberRole::Actor, 'Marit');
    foreach ([$joost, $marit] as $member) {
        $this->event->attendees()->create(['production_member_id' => $member->id, 'call_time' => '19:00', 'source' => AttendeeSource::cases()[0]]);
    }
    CleanupList::assign(($this->job)('Bar'), $joost, true);
    $this->event->attendees()->where('production_member_id', $joost->id)->sole()->update(['response' => AttendeeResponse::Cancelled]);

    $people = collect(($this->page)()->inertiaProps('people'))->keyBy('display_name');
    expect($people['Joost'])->toMatchArray(['is_here' => false, 'has_cancelled' => true])
        ->and($people['Marit'])->toMatchArray(['is_here' => true, 'has_cancelled' => false])
        ->and($people['Regie'])->toMatchArray(['is_here' => false, 'has_cancelled' => false])
        ->and(($this->page)()->inertiaProps('jobs.0.members'))->toBe([$joost->id]);
});

test('the last performance comes first', function () {
    $last = ($this->evening)('2027-04-24');
    ($this->evening)('2027-05-01', data: ['kind' => EventKind::RunThrough]);
    ($this->evening)('2027-05-08', data: ['status' => 'draft']);
    ($this->page)()->assertInertia(fn ($page) => $page->where('event', $last->id)->has('days', 3));
    ($this->page)(['event' => $this->event->id])->assertInertia(fn ($page) => $page->where('event', $this->event->id));
});

test('nobody else sees anything of a list that is not shared', function (MemberRole $role, bool $isHead) {
    $job = ($this->job)('Geheime klus');
    $member = ($this->person)($role, isHead: $isHead);
    CleanupList::assign($job, $member, true);
    $this->actingAs($member->user);

    $this->get(route('productions.cleanup.index', $this->production))->assertNotFound();
    foreach (['show', 'pdf'] as $way) {
        $this->get(route("productions.print.{$way}", [$this->production, 'cleanup', 'event' => $this->event->id]))->assertNotFound();
    }
    $this->post(route('productions.cleanup.store', $this->production), ['event_id' => $this->event->id, 'title' => 'x'])->assertNotFound();
    $this->patch(route('productions.cleanup.update', [$this->production, $job]), ['title' => 'x'])->assertNotFound();
    $this->put(route('productions.cleanup.assign', [$this->production, $job, $member->id]), ['is_on' => false])->assertNotFound();
    foreach (['productions.show', 'productions.tasks.mine', 'productions.tasks.index', 'productions.departments.index', 'productions.print.index'] as $page) {
        $this->get(route($page, $this->production))->assertOk()->assertDontSee('Geheime klus');
    }
    $schedule = $this->get(route('productions.planning.schedule', $this->production))->assertOk();
    $schedule->assertDontSee('Geheime klus');
    expect(collect($schedule->inertiaProps('events'))->sum('cleanup_jobs'))->toBe(0);
})->with([
    'a player' => [MemberRole::Actor, false],
    'a head' => [MemberRole::Department, true],
]);

test('a list comes from another evening, without the names', function () {
    $old = Production::factory()->create(['name' => 'Toen']);
    ($this->person)(MemberRole::Director, 'Regie', $old, $this->director->user);
    $then = ($this->evening)('2026-04-18', $old);
    CleanupList::assign(($this->job)('Doeken', ['destination' => 'Zolder'], $then), ($this->person)(MemberRole::Actor, 'Joost', $old), true);
    ($this->job)('Afsluiten', ['audience' => 'last'], $then);
    ($this->job)('Bar');
    $old->forceFill(['closed_at' => now()])->save();

    expect(($this->page)()->inertiaProps('sources'))->toBe([['id' => $then->id, 'production' => 'Toen', 'date' => '2026-04-18', 'count' => 2]]);
    $take = fn (int $source) => $this->post(route('productions.cleanup.take-over', $this->production), ['event_id' => $this->event->id, 'source' => $source]);
    $take($then->id)->assertRedirect();
    expect(($this->page)()->inertiaProps('jobs'))->toHaveCount(3)
        ->{1}->toMatchArray(['title' => 'Doeken', 'destination' => 'Zolder', 'audience' => 'members', 'members' => []])
        ->{2}->toMatchArray(['title' => 'Afsluiten', 'audience' => 'last']);

    $strange = Production::factory()->create();
    ($this->person)(MemberRole::Actor, 'Regie', $strange, $this->director->user);
    $elsewhere = ($this->evening)('2026-04-18', $strange);
    ($this->job)('Vreemd', event: $elsewhere);
    $take($elsewhere->id)->assertNotFound();
});

test('a job of another production is not here', function () {
    $other = ($this->job)('Vreemd', event: ($this->evening)(production: Production::factory()->create()));
    $this->actingAs($this->director->user)->patch(route('productions.cleanup.update', [$this->production, $other]), ['title' => 'x'])->assertNotFound();
    $this->put(route('productions.cleanup.assign', [$this->production, $other, $this->director->id]), ['is_on' => true])->assertNotFound();
});

test('it is on paper with who does what', function () {
    $joost = ($this->person)(MemberRole::Actor, 'Joost');
    CleanupList::assign(($this->job)('Doeken', ['destination' => 'Zolder', 'extra' => 'Opvouwen']), $joost, true);
    ($this->job)('Podium', ['audience' => 'everyone']);
    $url = route('productions.print.show', [$this->production, 'cleanup', 'event' => $this->event->id]);
    $this->actingAs($this->director->user)->get($url)->assertOk()->assertSeeInOrder(['Opruimen', 'Doeken', 'Joost', 'Zolder', 'Opvouwen', 'Podium', 'Iedereen']);

    $this->event->forceFill(['cleanup_shared_at' => now()])->save();
    $this->actingAs($joost->user)->get($url)->assertOk()->assertSee('Doeken');
});

test('an evening that goes takes its list along, and says so to the director', function () {
    ($this->job)('Bar');
    $schedule = fn () => $this->actingAs($this->director->user)->get(route('productions.planning.schedule', $this->production))->inertiaProps('events.0.cleanup_jobs');
    expect($schedule())->toBe(1);
    $this->delete(route('productions.planning.events.destroy', [$this->production, $this->event]))->assertRedirect();
    $this->assertDatabaseCount('cleanup_jobs', 0);
});

test('a closed production only shows its list', function () {
    $job = ($this->job)('Bar');
    $this->production->forceFill(['closed_at' => now()])->save();
    ($this->page)()->assertOk()->assertInertia(fn ($page) => $page->has('jobs', 1));
    $this->delete(route('productions.cleanup.destroy', [$this->production, $job]))->assertForbidden();
});
