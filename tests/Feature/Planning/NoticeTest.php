<?php

use App\Enums\AttendeeResponse;
use App\Enums\Department;
use App\Enums\EventStatus;
use App\Enums\NotificationChannel;
use App\Enums\NotificationType;
use App\Jobs\SendScheduleChanges;
use App\Models\Event;
use App\Models\EventChange;
use App\Models\ProductionMember;
use App\Notifications\CommentReply;
use App\Notifications\EventReminder;
use App\Notifications\MemberCancelled;
use App\Notifications\ScheduleChanged;
use App\Notifications\SchedulePublished;
use App\Notifications\ScriptUpdated;
use App\Support\ScheduleMessage;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\Support\November;

beforeEach(function () {
    $this->travelTo('2026-11-02 09:00');
    $this->november = new November;
    Notification::fake();
});

function noticePage(string $name, mixed ...$more): string
{
    return route("productions.planning.{$name}", [test()->november->production, ...$more]);
}

/** For the kinds that are off until someone wants them. */
function wantsMail(NotificationType $type): void
{
    test()->november->production->members->each(fn ($member) => $member->user->prefer($type, NotificationChannel::Email, true));
}

function changesSent(): void
{
    (new SendScheduleChanges(test()->november->production, (int) EventChange::query()->max('id')))->handle();
}

test('five events published at once are one message for everyone called', function () {
    $november = $this->november;
    $events = collect(range(10, 14))->map(fn (int $day) => $november->save(['date' => "2026-11-{$day}"])->id);
    Notification::assertNothingSent();

    $this->post(noticePage('events.publish'), ['events' => $events->all()])->assertSessionHasNoErrors();

    Notification::assertCount(7);
    Notification::assertSentToTimes($november->players['Pien']->user, SchedulePublished::class, 1);
    Notification::assertNotSentTo($november->players['Freya']->user, SchedulePublished::class);
    Notification::assertNotSentTo($november->director->user, SchedulePublished::class);
    Notification::assertSentTo($november->players['Pien']->user, function (SchedulePublished $notice) {
        $text = $notice->text();

        // The own time, not that of the evening.
        return $text->subject === '5 nieuwe afspraken in je rooster'
            && count($text->items) === 5
            && $text->items[0] === ['title' => 'Dinsdag 10 november, 20:15', 'lines' => ['Repetitie · Scène 4 en 1', 'Aanvang 19:30']];
    });

    // Again is no news.
    $this->post(noticePage('events.publish'), ['events' => $events->all()]);
    Notification::assertCount(7);
});

test('a draft or an event that is gone is never in a message', function () {
    $event = $this->november->save(['publish' => true]);
    $notice = new SchedulePublished($this->november->players['Pien'], [$event->id]);
    expect($notice->shouldSend())->toBeTrue();

    $event->update(['status' => EventStatus::Draft]);
    expect($notice->shouldSend())->toBeFalse();
    $event->delete();
    expect($notice->shouldSend())->toBeFalse();
});

test('whoever may help hears of a build day', function () {
    $this->november->save([
        'kind' => 'build_day', 'title' => 'Decor', 'scenes' => [], 'department' => 'set', 'groups' => [['key' => 'department:band']],
        'signup_deadline' => '2026-11-08', 'publish' => true,
    ]);

    Notification::assertCount(1);
    Notification::assertSentTo($this->november->band->user, fn (SchedulePublished $notice) => $notice->text()->items[0]['lines'] === ['Bouwdag · Decor', 'Intekenen tot en met zondag 8 november']);
});

test('a preference turns off one kind of mail', function () {
    [$pien, $joris] = [$this->november->players['Pien']->user, $this->november->players['Joris']->user];
    $this->actingAs($pien)->put(route('notifications.update'), ['type' => 'schedule_changed', 'channel' => 'email', 'enabled' => false])->assertSessionHasNoErrors();

    $changed = new ScheduleChanged($this->november->players['Pien'], []);
    expect($changed->via($pien->fresh()))->toBe([])
        ->and($changed->via($joris))->toBe(['mail'])
        ->and((new SchedulePublished($this->november->players['Pien'], []))->via($pien->fresh()))->toBe(['mail'])
        // The other channel keeps its default.
        ->and($pien->fresh()->wants(NotificationType::ScheduleChanged, NotificationChannel::Push))->toBeTrue();
});

test('without a choice the defaults apply', function () {
    $wants = fn (NotificationChannel $channel) => collect(NotificationType::cases())->mapWithKeys(fn ($type) => [$type->value => $this->november->band->user->wants($type, $channel)])->all();

    expect($wants(NotificationChannel::Email))->toBe(['schedule_published' => true, 'schedule_changed' => true, 'reminder' => false, 'script_updated' => true, 'comment_reply' => false, 'recording_rejected' => true, 'record_again' => true, 'cancellation' => true, 'makeup_released' => true, 'work_assigned' => true, 'work_due' => true, 'admitted' => true, 'casting_changed' => true, 'cleanup_shared' => true])
        ->and($wants(NotificationChannel::Push))->toBe(['schedule_published' => true, 'schedule_changed' => true, 'reminder' => true, 'script_updated' => false, 'comment_reply' => false, 'recording_rejected' => true, 'record_again' => true, 'cancellation' => true, 'makeup_released' => true, 'work_assigned' => true, 'work_due' => true, 'admitted' => true, 'casting_changed' => true, 'cleanup_shared' => true]);
});

test('changes are gathered into one message', function () {
    $november = $this->november;
    $event = $november->save(['publish' => true]);
    Queue::fake([SendScheduleChanges::class]);
    $update = fn (array $with) => $this->actingAs($november->director->user)->put(noticePage('events.update', $event), $november->rehearsal($with))->assertSessionHasNoErrors();

    $update(['location' => 'Zaal 2']);
    $first = EventChange::query()->max('id');
    $update(['location' => 'Zaal 2', 'scenes' => [$november->row('4', '19:45')]]);
    $update(['location' => 'Zaal 3', 'scenes' => [$november->row('4', '19:45')]]);
    Queue::assertPushed(SendScheduleChanges::class, 3);

    // The first job leaves it to the last.
    (new SendScheduleChanges($november->production, $first))->handle();
    Notification::assertNotSentTo($november->players['Selma']->user, ScheduleChanged::class);
    changesSent();
    changesSent();

    Notification::assertSentToTimes($november->players['Selma']->user, ScheduleChanged::class, 1);
    Notification::assertSentTo($november->players['Selma']->user, fn (ScheduleChanged $notice) => $notice->text()->items === [[
        'title' => 'Dinsdag 10 november, 19:45',
        'lines' => ['Scène 4', 'Programma: was Scène 4 en 1, is nu Scène 4', 'Aanwezig vanaf: was 19:30, is nu 19:45', 'Locatie: was geen, is nu Zaal 3'],
    ]]);
    Notification::assertSentTo($november->players['Pien']->user, fn (ScheduleChanged $notice) => $notice->text()->items[0]['lines'] === ['Scène 4 en 1', 'Uit je rooster']);
});

test('what was put back is no change, and a removed event is one', function () {
    $november = $this->november;
    $event = $november->save(['publish' => true]);
    Queue::fake([SendScheduleChanges::class]);
    $this->put(noticePage('events.update', $event), $november->rehearsal(['location' => 'Zaal 2']));
    $this->put(noticePage('events.update', $event), $november->rehearsal(['location' => null]));
    changesSent();
    Notification::assertSentTimes(ScheduleChanged::class, 0);

    $this->put(noticePage('events.update', $event), $november->rehearsal(['location' => 'Zaal 2']));
    $this->delete(noticePage('events.destroy', $event));
    changesSent();
    Notification::assertSentTimes(ScheduleChanged::class, 7);
    Notification::assertSentTo($november->players['Selma']->user, fn (ScheduleChanged $notice) => count($notice->changes) === 1 && $notice->changes[0]['kind'] === 'removed');
});

test('the evening before everyone who comes is reminded once', function () {
    $november = $this->november;
    wantsMail(NotificationType::Reminder);
    $event = $november->save(['publish' => true]);
    $november->save(['start_time' => '14:00', 'end_time' => '16:00', 'scenes' => [$november->row('4', '14:00')], 'publish' => true]);
    $november->save(['scenes' => [$november->row('3', '19:30')]]);
    $event->attendees()->where('production_member_id', $november->players['Joris']->id)->update(['response' => AttendeeResponse::Cancelled]);

    // Six in the evening in Amsterdam.
    $this->travelTo('2026-11-09 17:00:30');
    $due = collect(app(Schedule::class)->dueEvents(app()));
    expect($due)->toHaveCount(1)->and($due->first()->command)->toContain('planning:remind');
    $this->artisan('planning:remind');

    Notification::assertSentTimes(EventReminder::class, 6);
    Notification::assertNotSentTo($november->players['Joris']->user, EventReminder::class);
    Notification::assertSentTo($november->players['Selma']->user, fn (EventReminder $notice) => $notice->text()->subject === 'Morgen: 2 afspraken');
});

test('a cancellation goes to who handles it, with the reason', function () {
    $november = $this->november;
    $band = ProductionMember::factory()->for($november->production)->departmentHead(Department::Band)->create();
    $set = ProductionMember::factory()->for($november->production)->departmentHead(Department::Set)->create();
    $event = $november->save(['groups' => [['key' => 'department:band']], 'publish' => true]);
    $respond = fn (ProductionMember $member, string $reason) => $this->actingAs($member->user)->put(noticePage('events.respond', $event), ['response' => 'cancelled', 'reason' => $reason]);

    $respond($november->players['Joris'], 'Ziek')->assertSessionHasNoErrors();
    $respond($november->players['Joris'], 'Nog steeds ziek');
    Notification::assertSentTimes(MemberCancelled::class, 1);
    Notification::assertSentTo($november->director->user, fn (MemberCancelled $notice) => $notice->text()->items[0]['lines'] === ['Repetitie · Scène 4 en 1', 'Ziek']);

    $respond($november->band, 'Optreden');
    Notification::assertSentTimes(MemberCancelled::class, 3);
    Notification::assertSentTo($band->user, MemberCancelled::class);
    Notification::assertNotSentTo($set->user, MemberCancelled::class);

    // Who lost the role hears nothing any more.
    $notice = new MemberCancelled($band, $event->attendees()->where('production_member_id', $november->band->id)->sole());
    expect($notice->shouldSend())->toBeTrue();
    $band->setRoles([], $band->departments());
    expect($notice->shouldSend())->toBeFalse();
});

test('a revision and a reply reach their readers', function () {
    $november = $this->november;
    wantsMail(NotificationType::CommentReply);
    [$selma, $pien] = [$november->players['Selma'], $november->players['Pien']];
    $this->actingAs($november->director->user)->post(route('productions.revisions.store', $november->production), ['summary' => 'Slot herschreven']);
    Notification::assertSentTimes(ScriptUpdated::class, $november->production->members()->count() - 1);

    $scene = $november->scenes['1'];
    $url = route('productions.comments.store', [$november->production, $scene]);
    $this->actingAs($selma->user)->post($url, ['body' => 'Klopt dit?', 'block_uid' => $scene->blocks()->first()->uid]);
    $parent = $scene->comments()->sole();
    $this->actingAs($pien->user)->post($url, ['body' => 'Ja.', 'parent_id' => $parent->id])->assertSessionHasNoErrors();
    Notification::assertSentTimes(CommentReply::class, 1);
    Notification::assertSentTo($selma->user, CommentReply::class);

    $this->actingAs($november->director->user)->post($url, ['body' => 'Aangepast.', 'parent_id' => $parent->id]);
    Notification::assertSentTimes(CommentReply::class, 3);
});

test('the mail is Dutch and shows words as they were typed', function () {
    $event = $this->november->save(['message' => "Neem *mee*: <b>tekst</b>\nen [water](https://example.com)", 'location' => 'Zaal & podium', 'publish' => true]);
    $mail = (new SchedulePublished($this->november->players['Pien'], [$event->id]))->toMail();
    $html = (string) $mail->render();

    expect($html)->toContain('Dinsdag 10 november, 20:15', 'Neem *mee*: &lt;b&gt;tekst&lt;/b&gt;', '[water](https://example.com)', 'Zaal &amp; podium', 'Bekijk afspraak', 'Meldingen instellen')
        ->not->toContain('<b>tekst</b>', 'All rights', 'Regards', '{{')
        ->and($mail->subject)->toBe("Nieuwe afspraak in je rooster · {$this->november->production->name}");
});

test('the text for the group names date, time, scenes and a link', function () {
    $event = $this->november->save(['location' => 'Grote zaal', 'publish' => true]);
    $this->november->save(['date' => '2026-11-17']);

    expect(ScheduleMessage::event($event))->toBe(implode("\n", [
        'Repetitie dinsdag 10 november, 19:30 tot 21:30', 'Scène 4 en 1', 'Grote zaal', noticePage('events.show', $event),
    ]))->and(ScheduleMessage::schedule($this->november->production, Event::all()))->toBe(implode("\n", [
        "Rooster {$this->november->production->name}", 'Di 10 nov 19:30: Repetitie · Scène 4 en 1', noticePage('schedule'),
    ]))->and(ScheduleMessage::event(Event::query()->latest('id')->first()))->toBeNull();
});
