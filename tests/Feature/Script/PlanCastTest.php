<?php

use App\Enums\MemberRole;
use App\Enums\SceneStatus;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\SceneTiming;
use App\Support\RunningOrder;
use App\Support\ScenePlan;
use Illuminate\Support\Facades\DB;

beforeEach(function () {
    $this->production = Production::factory()->create();
    [$this->hanna, $this->bram, $this->vera] = Character::factory()->for($this->production)->count(3)
        ->sequence(['name' => 'Hanna', 'position' => 0], ['name' => 'Bram', 'position' => 1], ['name' => 'Vera', 'position' => 2])->create();
    $this->actingAs(ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create()->user);
});

/** @return array<string, mixed> the first card */
function firstPlanCard(Production $production): array
{
    return (new ScenePlan($production))->rows()[0]['scene'];
}

function planLine(Scene $scene, Character $character, string $words): Block
{
    return Block::factory()->for($scene)->create([
        'type' => 'dialogue', 'character_id' => $character->id, 'speaker' => $character->name,
        'plain_text' => $words, 'content' => [['type' => 'text', 'text' => $words]], 'position' => $scene->blocks()->count(),
    ]);
}

test('who is in a scene is chosen until there is text, and the choice stays', function () {
    $this->post(route('productions.plan.store', $this->production), ['title' => 'Mist', 'characters' => ['', $this->hanna->id, $this->vera->id]])->assertSessionHasNoErrors();
    $scene = $this->production->planScenes()->sole();
    expect(firstPlanCard($this->production))->toMatchArray(['planned' => [$this->hanna->id, $this->vera->id], 'in_text' => null]);

    $this->post(route('productions.plan.start', [$this->production, $scene]));
    expect(firstPlanCard($this->production)['in_text'])->toBeNull();

    $line = planLine($scene, $this->hanna, 'Is daar iemand?');
    planLine($scene, $this->bram, 'Nee.');
    expect(firstPlanCard($this->production))->toMatchArray(['planned' => [$this->hanna->id, $this->vera->id], 'in_text' => [$this->hanna->id, $this->bram->id]]);

    // The scene changes, and so does the difference.
    $line->update(['character_id' => $this->vera->id]);
    expect(firstPlanCard($this->production))->toMatchArray(['planned' => [$this->hanna->id, $this->vera->id], 'in_text' => [$this->vera->id, $this->bram->id]]);

    $scene->blocks()->delete();
    expect(firstPlanCard($this->production)['in_text'])->toBeNull();
});

test('nobody can be chosen, and no choice changes nothing', function () {
    $scene = plannedScene($this->production);
    $scene->plannedCharacters()->attach($this->hanna);
    $url = route('productions.plan.update', [$this->production, $scene]);

    $this->patch($url, ['summary' => 'Kern'])->assertSessionHasNoErrors();
    expect(firstPlanCard($this->production)['planned'])->toBe([$this->hanna->id]);
    $this->patch($url, ['characters' => ['']])->assertSessionHasNoErrors();
    expect(firstPlanCard($this->production)['planned'])->toBe([]);

    $other = Character::factory()->for(Production::factory())->create();
    $this->patch($url, ['characters' => [$other->id]])->assertSessionHasErrors('characters.0');
});

test('the duration comes from the best source there is', function () {
    // At 150 words a minute this is two minutes.
    $scene = startedScene($this->production, '1');
    $scene->update(['planned_minutes' => 9]);
    planLine($scene, $this->hanna, trim(str_repeat('woord ', 300)));
    expect(firstPlanCard($this->production)['seconds'])->toBe(540);

    $scene->update(['status' => SceneStatus::Written]);
    expect(firstPlanCard($this->production)['seconds'])->toBe(120);

    SceneTiming::query()->create(['scene_id' => $scene->id, 'duration_seconds' => 200, 'words' => 300, 'directions' => 0, 'measured_at' => now()]);
    expect(firstPlanCard($this->production)['seconds'])->toBe(200);

    // What was measured counts for a sketch too.
    $scene->update(['status' => SceneStatus::Sketch]);
    expect(firstPlanCard($this->production)['seconds'])->toBe(200);
});

test('a scene without any source is counted as unknown', function () {
    plannedScene($this->production, null, ['title' => 'A', 'planned_minutes' => 7]);
    plannedScene($this->production, null, ['title' => 'B']);
    RunningOrder::insert($this->production, $this->production->musicItems()->create(['title' => 'Wals', 'duration_seconds' => 90]), null);
    startedScene($this->production, '1')->update(['status' => SceneStatus::Written]);

    expect((new ScenePlan($this->production))->duration())->toBe(['seconds' => 510, 'unknown' => 2]);
});

test('the duration is a number of minutes', function (mixed $minutes, bool $isRight) {
    $response = $this->post(route('productions.plan.store', $this->production), ['title' => 'A', 'planned_minutes' => $minutes]);
    $isRight ? $response->assertSessionHasNoErrors() : $response->assertSessionHasErrors('planned_minutes');
})->with([[12, true], ['', true], [0, false], [241, false], ['lang', false]]);

test('the plan of a whole play asks the database a fixed number of times', function () {
    $count = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        (new ScenePlan($this->production))->rows();

        return count(DB::getQueryLog());
    };

    planLine(startedScene($this->production, '1'), $this->hanna, 'Een.');
    $one = $count();

    foreach (range(2, 6) as $number) {
        planLine(startedScene($this->production, (string) $number), $this->bram, 'Meer.');
        plannedScene($this->production)->plannedCharacters()->attach($this->vera);
    }

    expect($count())->toBe($one);
});
