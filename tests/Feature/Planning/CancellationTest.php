<?php

use App\Enums\AttendeeResponse;
use App\Enums\Department;
use App\Enums\EventStatus;
use App\Enums\MemberRole;
use App\Models\Event;
use App\Models\EventAttendee;
use App\Models\EventChange;
use App\Models\ProductionMember;
use App\Models\User;
use Tests\Support\November;

beforeEach(function () {
    $this->travelTo('2026-11-09 07:12');
    $this->november = new November;
    $this->event = $this->november->save(['publish' => true]);
});

function respond(ProductionMember $member, string $response, ?string $reason = null, ?Event $event = null)
{
    return test()->actingAs($member->user)->put(
        route('productions.planning.events.respond', [$member->production, $event ?? test()->event]),
        ['response' => $response, 'reason' => $reason],
    );
}

function rowOf(ProductionMember $member): EventAttendee
{
    return EventAttendee::query()->where('production_member_id', $member->id)->latest('id')->firstOrFail();
}

test('the director sees what the cancellation of Joris does to the evening', function () {
    $november = $this->november;
    respond($november->players['Joris'], 'cancelled', 'Moet onverwacht werken.')->assertSessionHasNoErrors();

    $this->actingAs($november->director->user)->get(route('productions.planning.cancellations', $november->production))
        ->assertInertia(fn ($page) => $page
            ->where('currentProduction.open_cancellations', 1)
            ->has('cancellations', 1)
            ->where('chosen.member.name', 'Joris')
            ->where('chosen.reason', 'Moet onverwacht werken.')
            ->where('chosen.earlier', 0)
            ->where('chosen.impact.called', 7)
            ->where('chosen.impact.only_for', ['Mare', 'Pien'])
            ->where('chosen.impact.scenes.0.label', '4')
            ->where('chosen.impact.scenes.0.available', 4)->where('chosen.impact.scenes.0.total', 4)
            ->where('chosen.impact.scenes.1.label', '1')
            ->where('chosen.impact.scenes.1.available', 6)->where('chosen.impact.scenes.1.total', 7)
            ->where('chosen.impact.scenes.1.missing.0.roles', ['Rol van Joris']));
});

test('leaving it handles the cancellation and leaves the event alone', function () {
    $november = $this->november;
    respond($november->players['Joris'], 'cancelled', 'Ziek');
    respond($november->players['Pien'], 'cancelled', 'Ziek');
    $before = $this->event->fresh()->toArray();

    $this->actingAs($november->director->user)
        ->put(route('productions.planning.cancellations.update', [$november->production, rowOf($november->players['Joris'])]), ['handled' => true])
        ->assertSessionHasNoErrors();

    $this->get(route('productions.planning.cancellations', $november->production))
        ->assertInertia(fn ($page) => $page->where('currentProduction.open_cancellations', 1)->has('cancellations', 2)->where('cancellations.0.member.name', 'Pien'));
    expect($this->event->fresh()->toArray())->toBe($before)
        ->and($this->event->attendees()->count())->toBe(7);
});

test('nobody else sees why someone cancelled', function () {
    $november = $this->november;
    respond($november->players['Joris'], 'cancelled', 'Geheime reden');
    $head = ProductionMember::factory()->for($november->production)->departmentHead(Department::Band)->create(['display_name' => 'Hoofd']);
    // A made up name may be Joris as well.
    User::query()->update(['name' => 'Iemand']);

    foreach ([$november->players['Pien'], $november->players['Selma']] as $player) {
        $this->actingAs($player->user);
        foreach (['schedule', 'mine', 'my-availability'] as $page) {
            $this->get(route("productions.planning.{$page}", $november->production))->assertOk()->assertDontSee('Geheime reden');
        }
        $this->get(route('productions.planning.events.show', [$november->production, $this->event]))->assertOk()
            ->assertDontSee('Geheime reden')->assertDontSee('Joris');
        $this->get(route('productions.planning.cancellations', $november->production))->assertForbidden();
    }

    $this->actingAs($head->user);
    foreach (['cancellations', 'schedule'] as $page) {
        $this->get(route("productions.planning.{$page}", $november->production))->assertOk()->assertDontSee('Geheime reden');
    }
    $this->get(route('productions.planning.events.show', [$november->production, $this->event]))->assertDontSee('Joris');
    $this->put(route('productions.planning.cancellations.update', [$november->production, rowOf($november->players['Joris'])]), ['handled' => true])->assertNotFound();
});

test('a head handles the cancellations of the own department', function () {
    $november = $this->november;
    $head = ProductionMember::factory()->for($november->production)->departmentHead(Department::Band)->create();
    $event = $november->save(['groups' => [['key' => 'department:band']], 'publish' => true]);
    respond($november->band, 'cancelled', 'Optreden elders', $event);

    $this->actingAs($head->user)->get(route('productions.planning.cancellations', $november->production))
        ->assertInertia(fn ($page) => $page->has('cancellations', 1)->where('currentProduction.open_cancellations', 1)->where('chosen.can_edit', false));
    $this->put(route('productions.planning.cancellations.update', [$november->production, rowOf($november->band)]), ['handled' => true])->assertSessionHasNoErrors();
});

test('cancelling needs a reason and is possible until the event starts', function () {
    $joris = $this->november->players['Joris'];
    respond($joris, 'cancelled')->assertSessionHasErrors('reason');

    // 19:29 and 19:30 on the clock in the hall.
    $this->travelTo('2026-11-10 18:29');
    respond($joris, 'cancelled', 'Te druk')->assertSessionHasNoErrors();
    respond($joris, 'coming')->assertSessionHasNoErrors();
    expect(rowOf($joris)->cancel_reason)->toBeNull()->and(rowOf($joris)->response)->toBe(AttendeeResponse::Coming);

    $this->travelTo('2026-11-10 18:30');
    respond($joris, 'cancelled', 'Te laat')->assertSessionHasErrors('response');
});

test('someone answers only for the own published events', function () {
    $november = $this->november;
    respond($november->players['Jurre'], 'coming')->assertNotFound();

    $draft = $november->save();
    respond($november->players['Selma'], 'coming', null, $draft)->assertNotFound();
    $this->get(route('productions.planning.events.show', [$november->production, $draft]))->assertNotFound();
});

test('the own list has the own times and no drafts', function () {
    $november = $this->november;
    $november->save(['date' => '2026-11-17']);
    $november->save(['date' => '2026-11-08', 'publish' => true]);

    foreach (['mine', 'schedule'] as $page) {
        $this->actingAs($november->players['Pien']->user)->get(route("productions.planning.{$page}", $november->production))
            ->assertInertia(fn ($page) => $page->component('productions/planning/my-schedule')
                ->has('events', 1)
                ->where('events.0.call_time', '20:15')
                ->where('events.0.can_respond', true));
    }
});

test('a series is published at once, or not at all', function () {
    $november = $this->november;
    $drafts = [$november->save(['date' => '2026-11-17'])->id, $november->save(['date' => '2026-11-24'])->id];
    $url = route('productions.planning.events.publish', $november->production);
    $head = ProductionMember::factory()->for($november->production)->departmentHead(Department::Set)->create();

    $this->actingAs($november->players['Pien']->user)->post($url, ['events' => $drafts])->assertForbidden();
    $this->actingAs($head->user)->post($url, ['events' => $drafts])->assertNotFound();
    $this->actingAs($november->director->user)->post($url, ['events' => [...$drafts, 9999]])->assertNotFound();
    expect(Event::query()->where('status', EventStatus::Draft)->count())->toBe(2);

    $this->post($url, ['events' => $drafts])->assertSessionHasNoErrors();
    expect(Event::query()->where('status', EventStatus::Draft)->count())->toBe(0);
});

test('a change in a published event is kept for whom it touches', function () {
    $november = $this->november;
    $this->actingAs($november->director->user);
    $url = route('productions.planning.events.update', [$november->production, $this->event]);

    // Scene 1 starts later, and Freya comes along for scene 6.
    $this->put($url, $november->rehearsal(['scenes' => [$november->row('4', '19:30'), $november->row('1', '20:30')]]))->assertSessionHasNoErrors();
    expect(EventChange::query()->pluck('kind', 'production_member_id')->all())->toEqual([
        $november->players['Pien']->id => 'changed', $november->players['Joris']->id => 'changed', $november->players['Mare']->id => 'changed',
    ])->and(EventChange::query()->first()->only('before', 'after'))->toMatchArray(['after' => [
        'label' => 'Scène 4 en 1', 'date' => '2026-11-10', 'call_time' => '20:30', 'end_time' => '21:30', 'location' => null, 'event_id' => $this->event->id,
    ]]);

    EventChange::query()->delete();
    $this->delete(route('productions.planning.events.destroy', [$november->production, $this->event]));
    expect(EventChange::query()->where('kind', 'removed')->whereNull('event_id')->count())->toBe(7);
});

test('a draft and an unchanged event leave no trace', function () {
    $november = $this->november;
    $draft = $november->save(['date' => '2026-11-17']);
    $this->put(route('productions.planning.events.update', [$november->production, $draft]), $november->rehearsal(['date' => '2026-11-24', 'publish' => true]));
    $this->put(route('productions.planning.events.update', [$november->production, $this->event]), $november->rehearsal());
    ProductionMember::factory()->for($november->production)->role(MemberRole::Actor)->create();

    expect(EventChange::query()->count())->toBe(0);
});
