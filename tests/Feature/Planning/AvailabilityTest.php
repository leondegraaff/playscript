<?php

use App\Enums\AvailabilityStatus;
use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Availability;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\AvailabilityMatrix;

beforeEach(function () {
    $this->travelTo('2026-10-20 12:00');
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->player = ProductionMember::factory()->for($this->production)->create(['display_name' => 'Selma']);
    $this->band = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Band)->create(['display_name' => 'Daan']);

    $this->actingAs($this->director->user)->post(route('productions.planning.rounds.store', $this->production), [
        'title' => 'Repetities najaar', 'deadline' => '2026-10-30', 'groups' => ['everyone'],
    ])->assertSessionHasNoErrors();
    $this->round = $this->production->availabilityRounds()->sole();

    addDates('2026-11-10', '2026-11-14', '2026-11-17');
});

function addDates(string ...$dates): void
{
    test()->actingAs(test()->director->user)
        ->post(route('productions.planning.rounds.dates.store', [test()->production, test()->round]), [
            'dates' => array_map(fn (string $date) => ['date' => $date, 'start_time' => '19:30', 'end_time' => '21:30', 'kind' => 'rehearsal'], $dates),
        ])->assertSessionHasNoErrors();
}

function answer(string $date, string $status, ?string $from = null, ?string $until = null)
{
    return test()->actingAs(test()->player->user)->put(
        route('productions.planning.answer', [test()->production, test()->round->dates()->where('date', $date)->sole()]),
        ['status' => $status, 'from_time' => $from, 'until_time' => $until],
    );
}

function confirmRound(ProductionMember $member)
{
    return test()->actingAs($member->user)->post(route('productions.planning.confirm', [test()->production, test()->round]));
}

/** @return array<string, string> what the director sees of a member, by date */
function seen(ProductionMember $member): array
{
    $matrix = AvailabilityMatrix::of(test()->production);

    return $matrix->rounds->sole()->dates->mapWithKeys(function ($date) use ($matrix, $member) {
        $answer = $matrix->answer($member->id, $date);

        return [$date->date => implode(' ', array_filter([$answer->status->value, $answer->from, $answer->until]))];
    })->all();
}

test('every date starts as yes and nothing is stored until someone answers', function () {
    $this->actingAs($this->player->user)->get(route('productions.planning.my-availability', $this->production))
        ->assertInertia(fn ($page) => $page
            ->has('rounds.0.dates', 3)
            ->where('rounds.0.dates.0.answer.status', 'yes')
            ->where('rounds.0.is_confirmed', false));

    expect(Availability::query()->count())->toBe(0)
        ->and(seen($this->player))->each->toBe('none');
});

test('the director sees exactly what a player filled in and confirmed', function () {
    answer('2026-11-10', 'partial', '20:00')->assertSessionHasNoErrors();
    answer('2026-11-14', 'no');
    expect(array_unique(array_values(seen($this->player))))->toBe(['none']);

    confirmRound($this->player)->assertSessionHasNoErrors();

    expect(seen($this->player))->toBe(['2026-11-10' => 'partial 20:00', '2026-11-14' => 'no', '2026-11-17' => 'yes']);

    $this->actingAs($this->director->user)->get(route('productions.planning.availability', $this->production))
        ->assertInertia(fn ($page) => $page->where('members', fn ($members) => collect($members)->firstWhere('name', 'Selma')['has_confirmed'] === true
            && collect($members)->firstWhere('name', 'Daan')['has_confirmed'] === false));

    answer('2026-11-14', 'yes');
    expect(seen($this->player)['2026-11-14'])->toBe('yes');
});

test('being away covers every date in the period, also one that is added later', function () {
    $this->actingAs($this->player->user)->post(route('productions.planning.absences.store', $this->production), [
        'from_date' => '2026-11-09', 'until_date' => '2026-11-15', 'note' => 'Vakantie',
    ])->assertSessionHasNoErrors();
    addDates('2026-11-12');

    expect(seen($this->player))->toBe(['2026-11-10' => 'no', '2026-11-12' => 'no', '2026-11-14' => 'no', '2026-11-17' => 'none']);

    $absence = $this->player->absences()->sole();
    $this->actingAs($this->band->user)->delete(route('productions.planning.absences.destroy', [$this->production, $absence->id]))->assertNotFound();
    $this->actingAs($this->player->user)->delete(route('productions.planning.absences.destroy', [$this->production, $absence->id]));
    expect(seen($this->player)['2026-11-10'])->toBe('none');
});

test('a date added after confirming waits for an answer', function () {
    confirmRound($this->player);
    $this->travel(1)->days();
    addDates('2026-11-24', '2026-11-28');
    answer('2026-11-28', 'maybe');

    expect(seen($this->player))->toMatchArray(['2026-11-17' => 'yes', '2026-11-24' => 'none', '2026-11-28' => 'maybe']);

    confirmRound($this->player);
    expect(seen($this->player)['2026-11-24'])->toBe('yes');
});

test('a time lies within the date', function (?string $from, ?string $until, ?string $field) {
    $response = answer('2026-11-10', 'partial', $from, $until);
    $field === null ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors($field);
})->with([
    ['20:00', null, null],
    [null, '21:00', null],
    ['20:00', '21:00', null],
    [null, null, 'from_time'],
    ['19:30', null, 'from_time'],
    [null, '21:30', 'until_time'],
    ['21:00', '20:00', 'until_time'],
]);

test('only who is asked can answer, and only while the round is open', function () {
    $this->round->setGroups(['department:band']);
    answer('2026-11-10', 'no')->assertForbidden();
    confirmRound($this->player)->assertForbidden();
    confirmRound($this->band)->assertSessionHasNoErrors();

    $this->actingAs($this->director->user)->put(route('productions.planning.rounds.close', [$this->production, $this->round]), ['closed' => true]);
    confirmRound($this->band)->assertSessionHasErrors('status');
    expect($this->round->dates()->count())->toBe(3);
});

test('answers of others are private', function () {
    $head = ProductionMember::factory()->for($this->production)->departmentHead(Department::Band)->create(['display_name' => 'Isa']);
    $url = route('productions.planning.availability', $this->production);

    foreach ([$this->player, $this->band] as $member) {
        $this->actingAs($member->user)->get($url)->assertForbidden();
    }

    $this->actingAs($head->user)->get($url)
        ->assertInertia(fn ($page) => $page->where('members', fn ($members) => collect($members)->pluck('name')->all() === ['Daan', 'Isa']));
});

test('only the director keeps rounds', function () {
    $head = ProductionMember::factory()->for($this->production)->departmentHead(Department::Band)->create();
    $place = [$this->production, $this->round];
    $date = $this->round->dates()->first();

    foreach ([$this->player, $head] as $member) {
        $this->actingAs($member->user);
        $this->post(route('productions.planning.rounds.store', $this->production))->assertForbidden();
        $this->put(route('productions.planning.rounds.update', $place))->assertForbidden();
        $this->put(route('productions.planning.rounds.close', $place))->assertForbidden();
        $this->post(route('productions.planning.rounds.dates.store', $place))->assertForbidden();
        $this->delete(route('productions.planning.rounds.dates.destroy', [...$place, $date]))->assertForbidden();
        $this->delete(route('productions.planning.rounds.destroy', $place))->assertForbidden();
    }

    expect($this->round->dates()->count())->toBe(3);
});

test('rounds and dates of another production stay out of reach', function () {
    $other = Production::factory()->create();
    $foreign = $other->availabilityRounds()->create(['title' => 'Elders', 'deadline' => '2026-10-30']);
    $foreign->setGroups(['everyone']);
    $date = $foreign->dates()->create(['date' => '2026-11-10', 'start_time' => '19:30', 'end_time' => '21:30']);

    $this->actingAs($this->director->user);
    $this->delete(route('productions.planning.rounds.destroy', [$this->production, $foreign]))->assertNotFound();
    $this->delete(route('productions.planning.rounds.dates.destroy', [$this->production, $this->round, $date]))->assertNotFound();
    $this->put(route('productions.planning.answer', [$this->production, $date]), ['status' => 'no'])->assertNotFound();
});

test('the same date is not added twice', function () {
    addDates('2026-11-10', '2026-11-11', '2026-11-11');
    expect($this->round->dates()->count())->toBe(4);
});

test('an event takes the answer of the date that was put forward for its time', function () {
    confirmRound($this->player);
    $on = fn (string $date, string $start, string $end) => AvailabilityMatrix::of($this->production)->on($this->player->id, $date, $start, $end)->status;

    expect($on('2026-11-10', '19:00', '22:00'))->toBe(AvailabilityStatus::Yes)
        ->and($on('2026-11-10', '10:00', '12:00'))->toBe(AvailabilityStatus::None)
        ->and($on('2026-11-11', '19:30', '21:30'))->toBe(AvailabilityStatus::None);
});
