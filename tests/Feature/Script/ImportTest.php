<?php

use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\RunningOrder;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
    $this->actingAs($this->writer->user);
    $this->scene = ordered('1', 'Het vertrek');
});

function ordered(string $number, string $title): Scene
{
    $scene = Scene::factory()->for(test()->production)->create(['number' => $number, 'title' => $title]);
    RunningOrder::insert(test()->production, $scene, null);

    return $scene;
}

function pasted(string $number, ?string $title, string ...$lines): array
{
    return [
        'number' => $number, 'title' => $title, 'heading' => trim("Scène {$number} - {$title}"),
        'blocks' => array_map(function (string $line) {
            [$speaker, $text] = str_contains($line, ': ') ? explode(': ', $line, 2) : [null, $line];

            return [
                'uid' => (string) Str::uuid(), 'type' => $speaker ? 'dialogue' : 'free', 'character_id' => null, 'speaker' => $speaker,
                'literal' => false, 'content' => [['type' => 'text', 'text' => $text]],
            ];
        }, $lines),
    ];
}

function import(array ...$scenes)
{
    return test()->postJson(route('productions.scenes.import', [test()->production, test()->scene]), ['client' => 'c', 'scenes' => $scenes]);
}

/** The running order with the text of every scene. */
function play(): array
{
    return array_map(
        fn (array $row) => [$row['scene']['number'], $row['scene']['title'], ...Block::query()->where('scene_id', $row['scene']['id'])->orderBy('position')->pluck('plain_text')],
        RunningOrder::toArray(test()->production),
    );
}

test('a pasted script becomes scenes after the open one', function () {
    ordered('9', 'Slot');

    import(pasted('2', 'Koffie', ' Een ', 'Goof: Hoi '), pasted('3', null, 'Twee'))->assertOk();

    expect(play())->toBe([
        ['1', 'Het vertrek'],
        ['2', 'Koffie', ' Een ', 'Hoi '],
        ['3', 'Zonder titel', 'Twee'],
        ['9', 'Slot'],
    ]);
});

test('an empty scene gets the text, a scene with text is left alone', function () {
    ordered('2', 'koffie');
    ordered('3', 'File');
    $full = ordered('4', 'Vol');
    Block::factory()->for($full)->create(['plain_text' => 'Blijft']);

    import(pasted('2', 'Koffie', 'Twee'), pasted('3', 'In de auto', 'Drie'), pasted('4', 'Vol', 'Vier'))->assertOk();

    expect(play())->toBe([
        ['1', 'Het vertrek'],
        ['2', 'koffie', 'Twee'],
        ['3', 'File', 'Scène 3 - In de auto', 'Drie'],
        ['4', 'Vol', 'Vier'],
        ['4', 'Vol', 'Blijft'],
    ]);
});

test('the same request twice does not double the script', function () {
    $scene = pasted('2', 'Koffie', 'Twee');
    import($scene)->assertOk();
    import($scene)->assertOk();

    expect(play())->toHaveCount(2);
});

test('a script with a mistake in it changes nothing', function () {
    $wrong = pasted('3', 'Fout', 'Drie');
    $wrong['blocks'][0]['content'] = [['type' => 'script']];

    import(pasted('2', 'Koffie', 'Twee'), $wrong)->assertUnprocessable();
    expect(play())->toHaveCount(1);
});

test('a whole play is imported quickly', function () {
    $scenes = array_map(fn (int $i) => pasted((string) $i, "Scène {$i}", ...array_fill(0, 170, 'Goof: Een regel tekst.')), range(2, 15));
    $start = microtime(true);
    import(...$scenes)->assertOk();

    expect(Block::query()->count())->toBe(14 * 170)
        ->and(microtime(true) - $start)->toBeLessThan(10);
});

test('unknown speakers are assigned in one go', function () {
    $goof = Character::factory()->for($this->production)->create(['name' => 'Goof']);
    import(pasted('2', 'Koffie', 'Cas: Hoi', 'Cassander: Dag', 'CAS: Ja', 'Gerrit: Nee', 'Tijdstip: 12 uur', 'Klant: Hm'))->assertOk();

    $this->getJson(route('productions.speakers.index', [$this->production, 'scene' => $this->scene->id]))
        ->assertJsonPath('unknown', [
            ['name' => 'Cas', 'count' => 2], ['name' => 'Cassander', 'count' => 1], ['name' => 'Gerrit', 'count' => 1],
            ['name' => 'Tijdstip', 'count' => 1], ['name' => 'Klant', 'count' => 1],
        ]);

    $this->putJson(route('productions.speakers.update', $this->production), ['scene_id' => $this->scene->id, 'choices' => [
        ['speaker' => 'Cas', 'alias_of' => 'Cassander'],
        ['speaker' => 'Cassander'],
        ['speaker' => 'Gerrit', 'character_id' => $goof->id],
        ['speaker' => 'Tijdstip', 'is_plain' => true],
    ]])->assertOk();

    $lines = Block::query()->with('character')->orderBy('position')->get()
        ->map(fn (Block $block) => [$block->type->value, $block->character?->name, $block->speaker, $block->plain_text])->all();
    expect($lines)->toBe([
        ['dialogue', 'Cassander', 'Cas', 'Hoi'],
        ['dialogue', 'Cassander', 'Cassander', 'Dag'],
        ['dialogue', 'Cassander', 'CAS', 'Ja'],
        ['dialogue', 'Goof', 'Gerrit', 'Nee'],
        ['free', null, null, 'Tijdstip: 12 uur'],
        ['dialogue', null, 'Klant', 'Hm'],
    ]);
});

test('only who writes the script can import', function () {
    $this->actingAs(ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create()->user);

    import(pasted('2', 'Koffie', 'Twee'))->assertForbidden();
    $this->putJson(route('productions.speakers.update', $this->production), ['choices' => [['speaker' => 'Cas']]])->assertForbidden();
});
