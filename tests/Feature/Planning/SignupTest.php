<?php

use App\Actions\TakeSlot;
use App\Enums\AttendeeResponse;
use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\EventChange;
use App\Models\EventSlot;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo('2026-11-01 12:00');
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->crew = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Set)->count(7)->create();
    $this->players = ProductionMember::factory()->for($this->production)->count(3)->sequence(['display_name' => 'Ruth'], ['display_name' => 'Pien'], ['display_name' => 'Greet'])->create();
    $this->players->each(fn ($player) => Casting::query()->create([
        'character_id' => Character::factory()->for($this->production)->create(['name' => "Rol van {$player->display_name}"])->id, 'production_member_id' => $player->id,
    ]));
});

function buildDay(array $with = []): array
{
    return [
        'kind' => 'build_day', 'title' => 'Decor platenzaak', 'date' => '2026-11-14', 'start_time' => '13:00', 'end_time' => '17:00',
        'department' => 'set', 'helpers_needed' => 6, 'signup_deadline' => '2026-11-12', 'groups' => [['key' => 'department:set'], ['key' => 'cast']],
        'tasks' => [['title' => 'Kast ombouwen'], ['title' => 'Boekenkast schilderen']], 'publish' => true, ...$with,
    ];
}

function fitting(array $with = []): array
{
    return [
        'kind' => 'fitting', 'title' => 'Kostuums', 'date' => '2026-11-19', 'start_time' => '19:00', 'end_time' => '20:10',
        'department' => 'wardrobe', 'slot_minutes' => 20, 'slot_assignment' => 'self', 'bring_along' => 'Zwarte schoenen',
        'groups' => [['key' => 'cast']], 'publish' => true, ...$with,
    ];
}

function planned(array $data): Event
{
    test()->actingAs(test()->director->user)->post(route('productions.planning.events.store', test()->production), $data)->assertSessionHasNoErrors();

    return Event::query()->latest('id')->firstOrFail();
}

function place(string $name, Event $event, mixed ...$more): string
{
    return route("productions.planning.events.{$name}", [test()->production, $event, ...$more]);
}

function signUp(ProductionMember $member, Event $event, string $part = 'whole')
{
    return test()->actingAs($member->user)->put(place('signup', $event), ['part_of_day' => $part]);
}

function take(ProductionMember $member, EventSlot $slot)
{
    return test()->actingAs($member->user)->put(place('slots.take', $slot->event, $slot));
}

test('the seventh helper for six places is refused with a clear message', function () {
    $event = planned(buildDay());
    $this->crew->take(6)->each(fn ($member) => signUp($member, $event)->assertSessionHasNoErrors());

    signUp($this->crew[6], $event)->assertSessionHasErrors(['part_of_day' => 'Alle 6 plekken zijn al bezet.']);
    expect($event->attendees()->count())->toBe(6);

    // Whoever is in may still change, and a place that comes free is for the next.
    signUp($this->crew[0], $event, 'second_half')->assertSessionHasNoErrors();
    $this->actingAs($this->crew[1]->user)->delete(place('withdraw', $event))->assertSessionHasNoErrors();
    signUp($this->crew[6], $event)->assertSessionHasNoErrors();
});

test('a build day calls nobody, and shows up for whom it asks', function () {
    $event = planned(buildDay());
    expect($event->attendees()->count())->toBe(0)->and($event->tasks->pluck('title')->all())->toBe(['Kast ombouwen', 'Boekenkast schilderen']);

    $band = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Band)->create();
    $this->actingAs($band->user)->get(place('show', $event))->assertNotFound();
    signUp($band, $event)->assertNotFound();

    $mine = route('productions.planning.mine', $this->production);
    $this->actingAs($this->players[0]->user)->get($mine)->assertInertia(fn ($page) => $page->has('open', 1)->has('events', 0));
    signUp($this->players[0], $event, 'second_half');
    $this->get($mine)->assertInertia(fn ($page) => $page->has('open', 0)->where('events.0.call_time', '15:00')->where('events.0.part', 'Vanaf 15:00'));

    $draft = planned(buildDay(['publish' => false]));
    $this->actingAs($this->players[0]->user)->get(place('show', $draft))->assertNotFound();
    signUp($this->players[0], $draft)->assertNotFound();
});

test('after the closing date only a cancellation with a reason is left', function () {
    $event = planned(buildDay());
    signUp($this->crew[0], $event);

    $this->travelTo('2026-11-13 09:00');
    signUp($this->crew[1], $event)->assertSessionHasErrors('part_of_day');
    $this->actingAs($this->crew[0]->user)->delete(place('withdraw', $event))->assertSessionHasErrors('part_of_day');
    $this->put(place('respond', $event), ['response' => 'cancelled', 'reason' => 'Ziek'])->assertSessionHasNoErrors();
    $this->put(place('respond', $event), ['response' => 'coming'])->assertSessionHasErrors('response');
    expect($event->attendees()->sole()->response)->toBe(AttendeeResponse::Cancelled);
});

test('fewer places than helpers is refused, and other times move the second half', function () {
    $event = planned(buildDay());
    signUp($this->crew[0], $event);
    signUp($this->crew[1], $event, 'second_half');
    $this->actingAs($this->director->user);

    $this->put(place('update', $event), buildDay(['helpers_needed' => 1]))->assertSessionHasErrors('helpers_needed');
    $this->put(place('update', $event), buildDay(['start_time' => '12:00']))->assertSessionHasNoErrors();
    expect($event->attendees()->pluck('call_time')->all())->toBe(['12:00', '14:30']);
});

test('a head plans build days for the own department only', function () {
    $head = ProductionMember::factory()->for($this->production)->departmentHead(Department::Set)->create();
    $url = route('productions.planning.events.store', $this->production);
    $this->actingAs($head->user);

    $this->post($url, buildDay(['publish' => false]))->assertSessionHasNoErrors();
    $event = Event::query()->sole();
    $this->get(place('edit', $event))->assertInertia(fn ($page) => $page->where('kinds', ['build_day', 'fitting'])->where('departments', ['set']));
    $this->post($url, buildDay(['department' => 'tech']))->assertForbidden();
    $this->put(place('update', $event), buildDay(['department' => 'tech']))->assertForbidden();

    $other = ProductionMember::factory()->for($this->production)->departmentHead(Department::Tech)->create();
    $this->actingAs($other->user)->get(place('edit', $event))->assertNotFound();
});

test('only whole slots fit in the evening', function () {
    expect(planned(fitting())->slots->pluck('start_time')->all())->toBe(['19:00', '19:20', '19:40']);

    $this->post(route('productions.planning.events.store', $this->production), fitting(['slot_minutes' => 90]))->assertSessionHasErrors('slot_minutes');
});

test('two requests at once for one slot have one winner', function () {
    $event = planned(fitting());
    [$first, $second] = $event->slots;
    take($this->players[1], $second)->assertSessionHasNoErrors();

    // Both read the slot while it was still free.
    $seenByRuth = EventSlot::query()->findOrFail($first->id);
    $seenByPien = EventSlot::query()->findOrFail($first->id);
    app(TakeSlot::class)->handle($seenByRuth, $this->players[0], AttendeeResponse::Coming);

    expect($seenByPien->production_member_id)->toBeNull()
        ->and(fn () => app(TakeSlot::class)->handle($seenByPien, $this->players[1], AttendeeResponse::Coming))->toThrow(ValidationException::class)
        ->and($first->fresh()->production_member_id)->toBe($this->players[0]->id)
        // Who loses keeps the earlier time.
        ->and($second->fresh()->production_member_id)->toBe($this->players[1]->id)
        ->and($event->attendees()->where('production_member_id', $this->players[1]->id)->sole()->call_time)->toBe('19:20');
});

test('taking another slot frees the first', function () {
    $event = planned(fitting());
    [$first, $second] = $event->slots;
    take($this->players[0], $first);
    take($this->players[0], $second)->assertSessionHasNoErrors();
    take($this->players[1], $second)->assertSessionHasErrors(['slot' => 'Dit tijdslot is net gekozen door iemand anders.']);
    take($this->players[1], $first)->assertSessionHasNoErrors();

    expect($event->attendees()->count())->toBe(2)
        ->and($event->attendees()->where('production_member_id', $this->players[0]->id)->sole()->call_time)->toBe('19:20');

    $this->actingAs($this->players[0]->user)->delete(place('slots.release', $event, $first))->assertForbidden();
    $this->delete(place('slots.release', $event, $second))->assertSessionHasNoErrors();
    expect($event->attendees()->count())->toBe(1);
});

test('a player sees of other slots only the name', function () {
    $event = planned(fitting());
    take($this->players[0], $event->slots[0]);

    $this->actingAs($this->players[1]->user)->get(place('show', $event))
        ->assertInertia(fn ($page) => $page
            ->where('fitting.slots.0', ['id' => $event->slots[0]->id, 'start_time' => '19:00', 'name' => 'Ruth', 'is_own' => false])
            ->where('fitting.waiting', [])->where('expected', [])->where('fitting.can_assign', false))
        ->assertDontSee('Rol van Ruth');
});

test('the director divides the slots when players do not', function () {
    $event = planned(fitting(['slot_assignment' => 'director']));
    $slot = $event->slots[0];
    take($this->players[0], $slot)->assertForbidden();
    $this->put(place('slots.take', $event, $slot), ['member_id' => $this->players[0]->id])->assertForbidden();

    $this->actingAs($this->director->user);
    $this->put(place('slots.take', $event, $slot), ['member_id' => $this->crew[0]->id])->assertSessionHasErrors('slot');
    $this->put(place('slots.take', $event, $slot), ['member_id' => $this->players[0]->id])->assertSessionHasNoErrors();
    expect($event->attendees()->sole()->response)->toBe(AttendeeResponse::None)->and(EventChange::query()->sole()->kind)->toBe('added');

    $this->delete(place('slots.release', $event, $slot))->assertSessionHasNoErrors();
    expect($event->attendees()->count())->toBe(0);
});

test('cancelling a fitting frees the slot', function () {
    $event = planned(fitting());
    take($this->players[0], $event->slots[0]);
    $this->put(place('respond', $event), ['response' => 'cancelled', 'reason' => 'Ziek'])->assertSessionHasNoErrors();
    take($this->players[1], $event->slots[0])->assertSessionHasNoErrors();
    take($this->players[0], $event->slots[1])->assertSessionHasNoErrors();

    expect($event->attendees()->where('response', AttendeeResponse::Cancelled)->count())->toBe(0);
});

test('a change never drops a slot that someone has', function () {
    $event = planned(fitting());
    take($this->players[0], $event->slots[2]);
    $this->actingAs($this->director->user);

    $this->put(place('update', $event), fitting(['end_time' => '19:40']))->assertSessionHasErrors(['slot_minutes' => 'Deze tijdsloten zijn al gekozen en zouden vervallen: 19:40 (Ruth).']);
    expect($event->fresh()->end_time)->toBe('20:10')->and($event->slots()->count())->toBe(3);

    $this->put(place('update', $event), fitting(['slot_minutes' => 40, 'end_time' => '21:00']))->assertSessionHasNoErrors();
    expect($event->slots()->pluck('start_time')->all())->toBe(['19:00', '19:40', '20:20']);
});

test('a slot of another event stays out of reach', function () {
    $slot = planned(fitting())->slots[0];
    $other = planned(fitting(['date' => '2026-11-20']));

    $this->actingAs($this->players[0]->user)->put(place('slots.take', $other, $slot))->assertNotFound();
});
