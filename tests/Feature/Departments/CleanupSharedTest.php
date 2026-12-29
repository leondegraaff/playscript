<?php

use App\Enums\AttendeeResponse;
use App\Enums\AttendeeSource;
use App\Enums\EventKind;
use App\Enums\MemberRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\CleanupShared;
use App\Support\CleanupList;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    Carbon::setTestNow('2027-04-17 12:00:00');
    $this->production = Production::factory()->create();
    $this->person = fn (string $name, MemberRole $role = MemberRole::Actor) => ProductionMember::factory()->for($this->production)->role($role)->create(['display_name' => $name]);
    $this->director = ($this->person)('Regie', MemberRole::Director);
    [$this->nina, $this->joost, $this->marit, $this->wim] = array_map($this->person, ['Nina', 'Joost', 'Marit', 'Wim']);
    $this->event = $this->production->events()->create(['kind' => EventKind::Performance, 'date' => '2027-04-17', 'start_time' => '20:00', 'end_time' => '22:30', 'status' => 'published']);

    foreach ([$this->director, $this->nina, $this->joost] as $member) {
        $this->event->attendees()->create(['production_member_id' => $member->id, 'call_time' => '19:00', 'source' => AttendeeSource::Group]);
    }
    $this->job = fn (string $title, array $members = [], array $data = []) => tap(CleanupList::add($this->event, ['title' => $title, ...$data]), fn ($job) => array_map(fn ($member) => CleanupList::assign($job, $member, true), $members));
    $this->share = fn () => $this->actingAs($this->director->user)->post(route('productions.cleanup.share', $this->production), ['event_id' => $this->event->id]);
    $this->put_ = fn (ProductionMember $as, string $what, $job, array $data) => $this->actingAs($as->user)->put(route("productions.cleanup.{$what}", [$this->production, $job]), $data);
    $this->list = fn (ProductionMember $as) => $this->actingAs($as->user)->get(route('productions.cleanup.show', [$this->production, $this->event]));
});

test('everybody of the evening is told once, with the own jobs', function () {
    $doeken = ($this->job)('Doeken', [$this->nina, $this->marit], ['destination' => 'Zolder']);
    ($this->job)('Podium', data: ['audience' => 'everyone']);
    $this->event->attendees()->where('production_member_id', $this->joost->id)->sole()->update(['response' => AttendeeResponse::Cancelled]);
    CleanupList::assign($doeken, $this->joost, true);

    ($this->share)()->assertSessionHasNoErrors();
    ($this->share)()->assertSessionHasNoErrors();
    ($this->job)('Later erbij', [$this->nina]);

    // Marit was not called but has a job; Joost cancelled; the director knows.
    foreach ([$this->nina, $this->marit] as $member) {
        Notification::assertSentToTimes($member->user, CleanupShared::class, 1);
    }
    Notification::assertCount(2);
    $text = (new CleanupShared($this->nina, $this->event->refresh()))->text();
    expect($text->items[0])->toBe(['title' => 'Doeken', 'lines' => ['Zolder']])
        ->and($text->subject)->toContain('zaterdag 17 april')
        ->and($text->url)->toBe(route('productions.cleanup.show', [$this->production, $this->event]))
        ->and((new CleanupShared($this->wim, $this->event))->text()->items)->toHaveCount(1);
});

test('an empty list, or one of an evening that is over, tells nobody', function () {
    ($this->share)()->assertSessionHasErrors('event_id');
    expect($this->event->refresh()->cleanup_shared_at)->toBeNull();
    ($this->job)('Bar', [$this->nina]);
    Carbon::setTestNow('2027-04-19 12:00:00');
    ($this->share)()->assertSessionHasNoErrors();
    Notification::assertNothingSent();
});

test('only the director shares', function () {
    ($this->job)('Bar');
    $this->actingAs($this->nina->user)->post(route('productions.cleanup.share', $this->production), ['event_id' => $this->event->id])->assertNotFound();
    $this->production->forceFill(['closed_at' => now()])->save();
    ($this->share)()->assertForbidden();
});

test('before it is shared there is no page, card, tick or help', function () {
    $job = ($this->job)('Bar', [$this->nina]);
    ($this->list)($this->nina)->assertNotFound();
    ($this->put_)($this->nina, 'done', $job, ['is_done' => true])->assertNotFound();
    ($this->put_)($this->wim, 'help', $job, ['is_on' => true])->assertNotFound();
    $home = fn () => $this->actingAs($this->nina->user)->get(route('productions.show', $this->production))->inertiaProps('cleanup');
    $page = fn () => $this->actingAs($this->nina->user)->get(route('productions.planning.events.show', [$this->production, $this->event]))->inertiaProps('event.has_cleanup');
    expect($home())->toBe([])->and($page())->toBeFalse();

    ($this->share)();
    expect($home())->toBe([['id' => $this->event->id, 'start_time' => '20:00', 'jobs' => ['Bar']]])->and($page())->toBeTrue();
    // A draft again is gone for everybody.
    $this->event->refresh()->update(['status' => 'draft']);
    ($this->list)($this->nina)->assertNotFound();
    ($this->put_)($this->nina, 'done', $job, ['is_done' => true])->assertNotFound();
    $outsider = ProductionMember::factory()->create();
    $this->event->update(['status' => 'published']);
    expect(($this->list)($outsider)->status())->toBeIn([403, 404]);
});

test('the card is there on the day itself, until the night is over', function (string $now, bool $isThere) {
    ($this->job)('Bar');
    ($this->share)();
    // The clock of the hall.
    Carbon::setTestNow(Carbon::parse($now, config('app.local_timezone')));
    expect($this->actingAs($this->wim->user)->get(route('productions.show', $this->production))->inertiaProps('cleanup'))->toHaveCount($isThere ? 1 : 0);
})->with([['2027-04-16 20:00', false], ['2027-04-17 09:00', true], ['2027-04-18 00:40', true], ['2027-04-18 09:00', false]]);

test('two who tick at once make one tick, and anybody takes it away', function () {
    $job = ($this->job)('Bar', [$this->nina]);
    ($this->share)();
    ($this->put_)($this->nina, 'done', $job, ['is_done' => true])->assertRedirect();
    $first = $job->refresh()->done_at;
    Carbon::setTestNow(now()->addMinute());
    ($this->put_)($this->joost, 'done', $job, ['is_done' => true]);
    expect($job->refresh())->done_by->toBe($this->nina->id)->and($job->done_at->equalTo($first))->toBeTrue();
    ($this->put_)($this->wim, 'done', $job, ['is_done' => false]);
    expect($job->refresh())->done_at->toBeNull()->done_by->toBeNull();
});

test('who is free helps, and may leave again', function () {
    $job = ($this->job)('Bar', [$this->nina]);
    ($this->share)();
    foreach ([$this->wim, $this->joost, $this->wim] as $member) {
        ($this->put_)($member, 'help', $job, ['is_on' => true])->assertRedirect();
    }
    expect($job->members()->pluck('display_name')->all())->toBe(['Joost', 'Nina', 'Wim'])
        ->and(($this->list)($this->wim)->inertiaProps('jobs.0'))->toMatchArray(['is_mine' => true, 'is_helping' => true, 'names' => ['Joost', 'Nina', 'Wim']]);

    ($this->put_)($this->wim, 'help', $job, ['is_on' => false]);
    // What the director gave stays.
    ($this->put_)($this->nina, 'help', $job, ['is_on' => true]);
    ($this->put_)($this->nina, 'help', $job, ['is_on' => false]);
    expect($job->members()->pluck('display_name')->all())->toBe(['Joost', 'Nina']);
});

test('there is no helping with what is done or for everybody', function () {
    $done = ($this->job)('Bar', [$this->nina]);
    $all = ($this->job)('Podium', data: ['audience' => 'everyone']);
    ($this->share)();
    CleanupList::tick($done, $this->nina, true);
    ($this->put_)($this->wim, 'help', $done, ['is_on' => true]);
    ($this->put_)($this->wim, 'help', $all, ['is_on' => true]);
    expect($done->members()->count())->toBe(1)->and($all->members()->count())->toBe(0);
});

test('nobody reads on the list who cancelled', function () {
    ($this->job)('Bar', [$this->joost]);
    ($this->share)();
    $this->event->attendees()->where('production_member_id', $this->joost->id)->sole()->update(['response' => AttendeeResponse::Cancelled, 'cancel_reason' => 'Griep']);
    ($this->list)($this->nina)->assertOk()->assertDontSee('Griep')->assertDontSee('cancelled');
});
