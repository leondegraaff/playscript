<?php

use App\Enums\AttendeeResponse;
use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\Production;
use App\Models\ProductionMember;

beforeEach(function () {
    $this->travelTo('2026-11-01 12:00');
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create(['display_name' => 'Director']);

    foreach (['Selma', 'Greet'] as $name) {
        $this->{strtolower($name)} = $player = ProductionMember::factory()->for($this->production)->create(['display_name' => $name]);
        Casting::query()->create(['character_id' => Character::factory()->for($this->production)->create()->id, 'production_member_id' => $player->id]);
    }

    foreach ([Department::Set, Department::Tech, Department::Wardrobe, Department::Band] as $department) {
        $this->{$department->value} = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, $department)->create(['display_name' => $department->name]);
    }

    $this->actingAs($this->director->user);
});

/** @param array<string, mixed> $with */
function dressRehearsal(array $with = []): array
{
    return [
        'kind' => 'dress_rehearsal', 'date' => '2026-12-19', 'start_time' => '13:00', 'end_time' => '16:30',
        'groups' => [
            ['key' => 'department:set', 'call_time' => '11:00', 'note' => 'Opbouw'],
            ['key' => 'department:wardrobe', 'call_time' => '11:30'],
            ['key' => 'cast', 'call_time' => '12:00'],
            ['key' => 'department:band', 'call_time' => '12:30'],
        ],
        ...$with,
    ];
}

function saveEvent(array $data): Event
{
    test()->post(route('productions.planning.events.store', test()->production), $data)->assertSessionHasNoErrors()->assertRedirect();

    return Event::query()->latest('id')->firstOrFail();
}

/** @return array<string, string> */
function callTimes(Event $event): array
{
    return $event->attendees()->with('member')->get()->mapWithKeys(fn ($row) => [$row->member->display_name => $row->call_time])->all();
}

test('every member gets one row with the time of the group', function () {
    $event = saveEvent(dressRehearsal());

    expect(callTimes($event))->toEqual([
        $this->set->display_name => '11:00',
        $this->wardrobe->display_name => '11:30',
        'Selma' => '12:00', 'Greet' => '12:00',
        $this->band->display_name => '12:30',
    ])->and($event->attendees()->count())->toBe(5);
});

test('someone in two groups comes for the earliest time', function () {
    $event = saveEvent(dressRehearsal(['groups' => [
        ['key' => 'everyone'],
        ['key' => 'cast', 'call_time' => '12:00'],
        ['key' => 'supporting_cast', 'call_time' => '12:15'],
    ]]));

    expect(callTimes($event))->toMatchArray(['Selma' => '12:00', $this->tech->display_name => '13:00'])
        ->and($event->attendees()->count())->toBe($this->production->members()->count());
});

test('a draft is nowhere to be found for a player', function () {
    $event = saveEvent(dressRehearsal());
    $url = route('productions.planning.schedule', $this->production);
    $edit = route('productions.planning.events.edit', [$this->production, $event]);

    $this->actingAs($this->selma->user)->get($url)->assertDontSee('dress_rehearsal');
    $this->get($edit)->assertNotFound();
    $this->put(route('productions.planning.events.update', [$this->production, $event]), dressRehearsal())->assertNotFound();
    expect(Event::query()->seenBy($this->selma)->count())->toBe(0);

    $this->actingAs($this->director->user)->put(route('productions.planning.events.update', [$this->production, $event]), dressRehearsal(['publish' => true]))->assertSessionHasNoErrors();

    expect(Event::query()->seenBy($this->selma)->count())->toBe(1)
        ->and(Event::query()->seenBy($this->tech)->count())->toBe(0)
        ->and($event->fresh()->published_at)->not->toBeNull();
    $this->actingAs($this->selma->user)->get($edit)->assertForbidden();
});

test('only the director plans a whole play', function () {
    $head = ProductionMember::factory()->for($this->production)->departmentHead(Department::Set)->create();

    $this->actingAs($head->user)->post(route('productions.planning.events.store', $this->production), dressRehearsal())->assertForbidden();
    $this->actingAs($this->selma->user)->post(route('productions.planning.events.store', $this->production), dressRehearsal())->assertForbidden();
    expect(Event::query()->count())->toBe(0);
});

test('who stays called keeps the response, who is no longer called goes', function () {
    $event = saveEvent(dressRehearsal(['publish' => true]));
    $event->attendees()->update(['response' => AttendeeResponse::Coming]);

    $this->put(route('productions.planning.events.update', [$this->production, $event]), dressRehearsal(['groups' => [['key' => 'cast', 'call_time' => '11:45'], ['key' => 'department:tech']]]))->assertSessionHasNoErrors();

    $rows = $event->attendees()->with('member')->get()->keyBy('member.display_name');
    expect(callTimes($event))->toEqual(['Selma' => '11:45', 'Greet' => '11:45', $this->tech->display_name => '13:00'])
        ->and($rows['Selma']->response)->toBe(AttendeeResponse::Coming)
        ->and($rows[$this->tech->display_name]->response)->toBe(AttendeeResponse::None);
});

test('a change in the cast reaches the coming events and leaves the past alone', function () {
    $past = saveEvent(dressRehearsal(['date' => '2026-10-31']));
    $event = saveEvent(dressRehearsal());

    $this->put(route('productions.castings.update', $this->production), [
        'character_id' => Casting::query()->where('production_member_id', $this->greet->id)->value('character_id'), 'production_member_id' => null,
    ])->assertSessionHasNoErrors();

    expect(callTimes($event))->not->toHaveKey('Greet')->and(callTimes($past))->toHaveKey('Greet');
});

test('the evening keeps its moments, address and contact', function () {
    $event = saveEvent(dressRehearsal(['kind' => 'performance', 'title' => 'Voorstelling 1', 'address' => 'Dorpsstraat 1', 'contact_name' => 'Regie', 'moments' => [
        ['time' => '20:25', 'title' => 'Pauze', 'note' => '20 minuten'], ['time' => '19:00', 'title' => 'Zaal open'],
    ]]));

    expect($event->moments->pluck('title')->all())->toBe(['Zaal open', 'Pauze'])
        ->and($event->only('title', 'address', 'contact_name'))->toBe(['title' => 'Voorstelling 1', 'address' => 'Dorpsstraat 1', 'contact_name' => 'Regie']);
});

test('an event needs a group, and times in order', function (array $with, string $field) {
    $this->post(route('productions.planning.events.store', $this->production), dressRehearsal($with))->assertSessionHasErrors($field);
})->with([
    [['groups' => []], 'groups'],
    [['groups' => [['key' => 'generation:999']]], 'groups.0.key'],
    [['groups' => [['key' => 'cast', 'call_time' => '17:00']]], 'groups.0.call_time'],
    [['end_time' => '12:00'], 'end_time'],
]);

test('the form shows who can come on that date', function () {
    $round = $this->production->availabilityRounds()->create(['title' => 'Speelweek', 'deadline' => '2026-11-30']);
    $round->setGroups(['cast']);
    $date = $round->dates()->create(['date' => '2026-12-19', 'start_time' => '12:00', 'end_time' => '17:00']);
    $round->confirmations()->create(['production_member_id' => $this->selma->id, 'confirmed_at' => now()]);

    $this->get(route('productions.planning.events.create', [$this->production, 'date' => '2026-12-19', 'start_time' => '13:00', 'end_time' => '16:30']))
        ->assertInertia(fn ($page) => $page->where('people', function ($people) {
            $answers = collect($people)->pluck('answer.status', 'name');

            return $answers['Selma'] === 'yes' && $answers['Greet'] === 'none';
        }));

    saveEvent(dressRehearsal());
    $this->get(route('productions.planning.availability', $this->production))
        ->assertInertia(fn ($page) => $page->where('round.dates.0.planned', ['Hele stuk']));
});

test('an event of another production stays out of reach', function () {
    $foreign = Event::query()->forceCreate(['production_id' => Production::factory()->create()->id, 'kind' => 'performance', 'date' => '2026-12-22', 'start_time' => '19:30', 'end_time' => '21:30', 'status' => 'published']);

    $this->delete(route('productions.planning.events.destroy', [$this->production, $foreign]))->assertNotFound();
    expect($foreign->fresh())->not->toBeNull();
});
