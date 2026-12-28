<?php

use App\Enums\Department;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Event;
use App\Models\ProductionMember;
use App\Support\AvailabilityMatrix;
use App\Support\SceneCast;
use App\Support\ScenePick;
use App\Support\SceneReadiness;
use App\Support\SceneSuggester;
use Illuminate\Support\Str;
use Tests\Support\November;

beforeEach(function () {
    $this->travelTo('2026-11-01 12:00');
    $this->november = new November;
    $this->actingAs($this->november->director->user);
});

/** @return array<string, SceneReadiness> */
function readiness(): array
{
    $november = test()->november;
    $matrix = AvailabilityMatrix::of($november->production);
    $cast = new SceneCast($november->production);

    return array_map(fn ($scene) => SceneReadiness::on(
        $cast->needs(new ScenePick($scene->id)),
        fn (int $id) => $matrix->on($id, '2026-11-10', '19:30', '21:30'),
    ), $november->scenes);
}

function suggestions(string ...$numbers): array
{
    $november = test()->november;
    $matrix = AvailabilityMatrix::of($november->production);

    return (new SceneSuggester(new SceneCast($november->production)))->for(
        array_map(fn (string $number) => new ScenePick($november->scenes[$number]->id), $numbers),
        fn (int $id) => $matrix->on($id, '2026-11-10', '19:30', '21:30'),
    );
}

function speak(string $scene, Character $character, ?int $part = null): void
{
    test()->november->scenes[$scene]->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => 'dialogue', 'character_id' => $character->id, 'speaker' => $character->name, 'scene_part_id' => $part,
        'content' => [], 'plain_text' => '', 'position' => 99, 'version' => 1,
    ]);
}

test('on 10 November scene 4 is complete, scene 1 from eight and scene 3 misses Jurre', function () {
    $ready = readiness();

    expect($ready['4']->isComplete())->toBeTrue()->and($ready['4']->from)->toBeNull()
        ->and($ready['1']->isComplete())->toBeTrue()->and($ready['1']->from)->toBe('20:00')
        ->and($ready['3']->missing)->toHaveCount(1)
        ->and($ready['3']->missing[0]['name'])->toBe('Jurre')
        ->and($ready['3']->missing[0]['answer']['status'])->toBe('no');
});

test('no answer, perhaps and a role without a player leave a scene incomplete', function () {
    $november = $this->november;
    $november->date->availabilities()->create(['production_member_id' => $november->players['Greet']->id, 'status' => 'maybe']);
    speak('6', Character::factory()->for($november->production)->create(['name' => 'Onbezet']));

    expect(collect(readiness()['6']->missing)->mapWithKeys(fn ($each) => [$each['name'] ?? $each['roles'][0] => $each['answer']['status'] ?? null])->all())
        ->toBe(['Greet' => 'maybe', 'Freya' => 'none', 'Onbezet' => null]);
});

test('who leaves early and who comes late do not meet', function () {
    $this->november->date->availabilities()->create(['production_member_id' => $this->november->players['Pien']->id, 'status' => 'partial', 'until_time' => '20:00']);

    expect(readiness()['1']->isComplete())->toBeFalse();
});

test('scene 1 is the first suggestion next to scene 4', function () {
    // As many extra players, but another set.
    foreach (['Pien', 'Mare', 'Greet', 'Koos'] as $name) {
        speak('3', Character::query()->where('name', "Rol van {$name}")->sole());
    }
    $this->november->date->availabilities()->where('status', 'no')->delete();

    $found = suggestions('4');
    expect(array_column($found, 'number'))->toBe(['1', '3'])
        ->and($found[0])->toMatchArray(['shared' => 4, 'extra' => 3, 'same_set' => true, 'from' => '20:00'])
        ->and($found[1])->toMatchArray(['extra' => 3, 'same_set' => false]);
});

test('a scene that misses someone is no suggestion', function () {
    expect(array_column(suggestions('4'), 'number'))->toBe(['1']);
});

test('who is only in the later scene is called for that time', function () {
    $event = $this->november->save();
    $times = $event->attendees()->with('member')->get()->pluck('call_time', 'member.display_name')->all();

    expect($times)->toEqual([
        'Selma' => '19:30', 'Greet' => '19:30', 'Koos' => '19:30', 'Maurits' => '19:30',
        'Pien' => '20:15', 'Joris' => '20:15', 'Mare' => '20:15',
    ])->and($event->label())->toBe('Scène 4 en 1');
});

test('scenes are kept in the order of the evening, whatever the order of the form', function () {
    $event = $this->november->save(['scenes' => [$this->november->row('1', '20:15'), $this->november->row('4', '19:30')]]);

    expect($event->scenes->pluck('scene.number')->all())->toBe(['4', '1']);
});

test('the form tells per scene who is missing and offers the band for music', function () {
    $november = $this->november;
    $url = fn (string $picks) => route('productions.planning.events.create', [$november->production, 'date' => '2026-11-10', 'start_time' => '19:30', 'end_time' => '21:30', 'scenes' => $picks]);
    [$one, $four, $six] = [$november->scenes['1']->id, $november->scenes['4']->id, $november->scenes['6']->id];

    $this->get($url("{$one}.0.0@19:30,{$six}.0.0@20:45"))->assertInertia(fn ($page) => $page
        ->where('evening.scenes', fn ($scenes) => array_column($scenes["{$one}.0.0"]['missing'], 'name') === ['Joris'])
        ->where('evening.band_from', '20:45')
        ->where('evening.calls', fn ($calls) => $calls[$november->players['Freya']->id] === '20:45'));

    $this->get($url("{$four}.0.0@19:30"))->assertInertia(fn ($page) => $page
        ->where('evening.band_from', null)
        ->where('evening.suggestions.0.number', '1'));
});

test('a part asks only for who is in it', function () {
    $november = $this->november;
    $part = $november->scenes['1']->parts()->create(['title' => 'Het vertrek', 'position' => 0]);
    $november->scenes['1']->blocks()->whereIn('character_id', Character::query()->whereIn('name', ['Rol van Pien', 'Rol van Koos'])->select('id'))->update(['scene_part_id' => $part->id]);
    $row = [...$november->row('1', '19:30'), 'scene_part_id' => $part->id];
    $event = $november->save(['scenes' => [$row]]);

    expect($event->attendees)->toHaveCount(2)->and($event->label())->toBe('Scène 1 (Het vertrek)');

    $this->post(route('productions.planning.events.store', $november->production), $november->rehearsal(['scenes' => [[...$row, 'scene_id' => $november->scenes['4']->id]]]))
        ->assertSessionHasErrors('scenes.0.scene_id');
});

test('a scene of two generations asks for both, unless one is chosen', function () {
    $november = $this->november;
    $character = Character::factory()->for($november->production)->create(['name' => 'Marilou']);
    $players = [];

    foreach (['A', 'B', 'C'] as $position => $letter) {
        $generation = $november->production->generations()->create(['letter' => $letter, 'position' => $position]);
        $players[$letter] = ProductionMember::factory()->for($november->production)->create();
        Casting::query()->create(['character_id' => $character->id, 'generation_id' => $generation->id, 'production_member_id' => $players[$letter]->id]);
        $letter === 'B' || $november->scenes['3']->generations()->attach($generation);
    }

    $november->scenes['3']->blocks()->delete();
    speak('3', $character);
    $cast = new SceneCast($november->production);
    $generation = $november->scenes['3']->generations()->first();

    expect($cast->needs(new ScenePick($november->scenes['3']->id)))->toHaveCount(2)
        ->and($cast->needs(new ScenePick($november->scenes['3']->id, null, $generation->id))[0]['roles'])->toBe(['Marilou A']);
});

test('the overview shows what can be done on the chosen date and what is left', function () {
    $november = $this->november;
    $november->save();

    $this->get(route('productions.planning.availability', [$november->production, 'date' => $november->date->id, 'scenes' => "{$november->scenes['4']->id}.0.0"]))
        ->assertInertia(fn ($page) => $page
            ->has('plan.scenes', 4)
            ->where('plan.suggestions.0.number', '1')
            ->where('round.dates.0.planned', ['Scène 4 en 1'])
            ->where('coverage.unplanned', ['3', '6']));

    $head = ProductionMember::factory()->for($november->production)->departmentHead(Department::Band)->create();
    $this->actingAs($head->user)->get(route('productions.planning.availability', [$november->production, 'date' => $november->date->id]))
        ->assertInertia(fn ($page) => $page->where('plan', null)->where('coverage', null));
});

test('a rehearsal needs someone, and scenes within its time', function () {
    $november = $this->november;
    $url = route('productions.planning.events.store', $november->production);

    $this->post($url, $november->rehearsal(['scenes' => []]))->assertSessionHasErrors('scenes');
    $this->post($url, $november->rehearsal(['scenes' => [$november->row('4', '21:30')]]))->assertSessionHasErrors('scenes.0.start_time');
    $this->post($url, $november->rehearsal(['scenes' => [$november->row('4', '19:30'), $november->row('4', '20:00')]]))->assertSessionHasErrors('scenes.1.scene_id');
    expect(Event::query()->count())->toBe(0);

    $november->save(['scenes' => [], 'groups' => [['key' => 'department:band', 'call_time' => '20:00']]]);
    expect(Event::query()->sole()->attendees()->pluck('call_time')->all())->toBe(['20:00']);
});

test('a scene that goes takes its players off the list', function () {
    $event = $this->november->save();
    $this->delete(route('productions.scenes.destroy', [$this->november->production, $this->november->scenes['1']]))->assertRedirect();

    expect($event->attendees()->count())->toBe(4);
});
