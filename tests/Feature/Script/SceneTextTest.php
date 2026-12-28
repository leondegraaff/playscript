<?php

use App\Enums\BlockType;
use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->scene = Scene::factory()->for($this->production)->create();
    $this->govert = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Govert']);
    $this->jolijn = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create(['display_name' => 'Jolijn']);
});

function text(string $text, array $extra = []): array
{
    return [
        'uid' => (string) Str::uuid(), 'base' => null, 'type' => 'free', 'character_id' => null, 'speaker' => null,
        'literal' => false, 'part_id' => null, 'content' => $text === '' ? [] : [['type' => 'text', 'text' => $text]], ...$extra,
    ];
}

function placement(array $block, ?array $after = null, ?array $before = null): array
{
    return ['uid' => $block['uid'], 'after' => $after['uid'] ?? null, 'before' => $before['uid'] ?? null];
}

/** One tab of one person. */
function sync(ProductionMember $member, array $data = [], ?string $client = null)
{
    return test()->actingAs($member->user)->postJson(
        route('productions.scenes.sync', [test()->production, test()->scene]),
        ['client' => $client ?? "tab-{$member->id}", 'since' => 0, ...$data],
    );
}

function script(): array
{
    return test()->scene->blocks()->pluck('plain_text')->all();
}

test('new paragraphs are stored in order, with their spaces', function () {
    [$a, $b, $c] = [text('Een '), text(''), text(' Drie')];

    sync($this->govert, ['upserts' => [$a, $b, $c], 'places' => [placement($a), placement($b, $a), placement($c, $b)]])
        ->assertOk()
        ->assertJsonPath('order', [$a['uid'], $b['uid'], $c['uid']])
        ->assertJsonPath('blocks.0.content.0.text', 'Een ');

    expect(script())->toBe(['Een ', '', ' Drie']);
});

test('others receive only what changed', function () {
    [$a, $b] = [text('Een'), text('Twee')];
    $version = sync($this->govert, ['upserts' => [$a, $b], 'places' => [placement($a), placement($b, $a)]])->json('version');

    sync($this->jolijn, ['since' => $version])->assertJsonCount(0, 'blocks')->assertJsonCount(2, 'order');

    sync($this->govert, ['since' => $version, 'upserts' => [[...text('Twee!'), 'uid' => $b['uid'], 'base' => $version]]]);
    sync($this->jolijn, ['since' => $version])
        ->assertJsonCount(1, 'blocks')
        ->assertJsonPath('blocks.0.uid', $b['uid'])
        ->assertJsonPath('blocks.0.content.0.text', 'Twee!');
});

test('a block keeps its id when it changes and moves', function () {
    [$a, $b, $c] = [text('Een'), text('Twee'), text('Drie')];
    $version = sync($this->govert, ['upserts' => [$a, $b, $c], 'places' => [placement($a), placement($b, $a), placement($c, $b)]])->json('version');
    $id = $this->scene->blocks()->where('uid', $c['uid'])->value('id');

    sync($this->govert, ['upserts' => [[...$c, 'base' => $version, 'type' => 'heading']], 'places' => [placement($c, null, $a)]]);

    expect(script())->toBe(['Drie', 'Een', 'Twee'])
        ->and($this->scene->blocks()->first()->id)->toBe($id)
        ->and($this->scene->blocks()->first()->type)->toBe(BlockType::Heading);
});

test('inserting in the same spot many times keeps the order', function () {
    [$first, $last] = [text('eerste'), text('laatste')];
    sync($this->govert, ['upserts' => [$first, $last], 'places' => [placement($first), placement($last, $first)]]);

    foreach (range(1, 15) as $number) {
        $new = text((string) $number);
        sync($this->govert, ['upserts' => [$new], 'places' => [placement($new, $first, $last)]])->assertOk();
    }

    expect(script())->toBe(['eerste', ...array_map(strval(...), range(15, 1)), 'laatste']);
});

test('the paragraph with the cursor is locked for others until it is left', function () {
    $a = text('Een');
    $version = sync($this->govert, ['upserts' => [$a], 'places' => [placement($a)], 'focus' => $a['uid']])->json('version');
    $change = ['upserts' => [[...$a, 'base' => $version, 'content' => [['type' => 'text', 'text' => 'Anders']]]]];

    sync($this->jolijn, ['focus' => $a['uid']])->assertJsonPath("locks.{$a['uid']}", 'Govert');
    sync($this->jolijn, $change)->assertJsonPath('refused', [$a['uid']]);
    sync($this->jolijn, ['deletes' => [['uid' => $a['uid'], 'base' => $version]]])->assertJsonPath('refused', [$a['uid']]);
    expect(script())->toBe(['Een']);

    sync($this->govert, ['focus' => null]);
    sync($this->jolijn, $change)->assertJsonPath('refused', []);
    expect(script())->toBe(['Anders']);
});

test('a lock ends after half a minute without a sign of life', function () {
    $a = text('Een');
    sync($this->govert, ['upserts' => [$a], 'places' => [placement($a)], 'focus' => $a['uid']]);

    $this->travel(20)->seconds();
    sync($this->govert, ['focus' => $a['uid']]);
    $this->travel(20)->seconds();
    sync($this->jolijn)->assertJsonPath("locks.{$a['uid']}", 'Govert');

    $this->travel(11)->seconds();
    expect(sync($this->jolijn, ['focus' => $a['uid']])->json('locks'))->toBe([]);
    sync($this->govert)->assertJsonPath("locks.{$a['uid']}", 'Jolijn');
});

test('a change on an old version is refused and returns the current text', function () {
    $a = text('Een');
    $version = sync($this->govert, ['upserts' => [$a], 'places' => [placement($a)]])->json('version');
    $latest = sync($this->govert, ['upserts' => [[...$a, 'base' => $version, 'content' => [['type' => 'text', 'text' => 'Van Govert']]]]])->json('version');

    sync($this->jolijn, ['since' => $latest, 'upserts' => [[...$a, 'base' => $version, 'content' => [['type' => 'text', 'text' => 'Van Jolijn']]]]])
        ->assertJsonPath('refused', [$a['uid']])
        ->assertJsonPath('blocks.0.content.0.text', 'Van Govert');
});

test('a change can be sent again after a lost answer', function () {
    $a = text('Een');
    $save = ['upserts' => [$a], 'places' => [placement($a)]];
    sync($this->govert, $save);
    sync($this->govert, $save)->assertJsonPath('refused', []);

    $further = ['upserts' => [[...$a, 'content' => [['type' => 'text', 'text' => 'Een en meer']]]]];
    sync($this->govert, $further)->assertJsonPath('refused', []);

    expect(script())->toBe(['Een en meer']);
});

test('a paragraph someone else removed comes back when it was being written', function () {
    [$a, $b, $c] = [text('Een'), text('Twee'), text('Drie')];
    $version = sync($this->govert, ['upserts' => [$a, $b, $c], 'places' => [placement($a), placement($b, $a), placement($c, $b)]])->json('version');
    sync($this->govert, ['deletes' => [['uid' => $a['uid'], 'base' => $version], ['uid' => $b['uid'], 'base' => $version]]]);

    $again = [...$b, 'base' => $version, 'content' => [['type' => 'text', 'text' => 'Twee, van Jolijn']]];
    sync($this->jolijn, ['upserts' => [$again], 'places' => [placement($b, $a, $c)]])->assertJsonPath('refused', []);

    expect(script())->toBe(['Twee, van Jolijn', 'Drie']);
});

test('a line belongs to a character of this production only', function () {
    $goof = Character::factory()->for($this->production)->create(['name' => 'Goof']);
    $stranger = Character::factory()->create();
    $line = fn (?int $id, string $type = 'dialogue') => text('Hoi', ['type' => $type, 'character_id' => $id, 'speaker' => 'Goof']);
    $blocks = [$line($goof->id), $line($stranger->id), $line($goof->id, 'free')];

    sync($this->govert, ['upserts' => $blocks]);

    expect($this->scene->blocks()->pluck('character_id')->all())->toBe([$goof->id, null, null])
        ->and($this->scene->blocks()->pluck('speaker')->all())->toBe(['Goof', 'Goof', null]);
    $this->actingAs($this->govert->user)
        ->delete(route('productions.characters.destroy', [$this->production, $goof]))
        ->assertSessionHasErrors('character');
});

test('unknown content is refused as a whole', function (mixed $content) {
    sync($this->govert, ['upserts' => [text('Goed'), text('', ['content' => $content])]])->assertUnprocessable();
    expect(script())->toBe([]);
})->with([
    'unknown node' => [[['type' => 'image', 'src' => 'x']]],
    'unknown mark' => [[['type' => 'text', 'text' => 'a', 'marks' => [['type' => 'link']]]]],
    'no text' => [[['type' => 'text']]],
    'object' => [['type' => 'text', 'text' => 'a']],
]);

test('an actor reads along but does not write or lock', function () {
    $a = text('Een');
    sync($this->govert, ['upserts' => [$a], 'places' => [placement($a)]]);
    $actor = ProductionMember::factory()->for($this->production)->create();

    sync($actor)->assertOk()->assertJsonCount(1, 'blocks');
    sync($actor, ['focus' => $a['uid']])->assertForbidden();
    sync($actor, ['upserts' => [text('X')]])->assertForbidden();
    sync($actor, ['deletes' => [['uid' => $a['uid'], 'base' => 1]]])->assertForbidden();
    $this->postJson(route('productions.speakers.store', $this->production), ['speaker' => 'Cas'])->assertForbidden();
    expect(script())->toBe(['Een']);
});

test('a scene is only found within its own production', function () {
    $other = ProductionMember::factory()->role(MemberRole::Admin)->create();

    $this->actingAs($other->user);
    $this->get(route('productions.scenes.show', [$other->production, $this->scene]))->assertNotFound();
    $this->postJson(route('productions.scenes.sync', [$other->production, $this->scene]), ['client' => 'x', 'since' => 0])->assertNotFound();
});

test('Cas becomes an alias of Cassander and his lines elsewhere follow', function () {
    $cassander = Character::factory()->for($this->production)->create(['name' => 'Cassander']);
    $elsewhere = Block::factory()->for(Scene::factory()->for($this->production))->create(['type' => 'dialogue', 'speaker' => 'CAS']);
    $here = Block::factory()->for($this->scene)->create(['type' => 'dialogue', 'speaker' => 'Cas']);
    $spoken = Block::factory()->for($this->scene)->create(['plain_text' => 'Cas, kijk eens goed']);
    $this->actingAs($this->govert->user);
    $choose = fn (?int $id) => $this->postJson(route('productions.speakers.store', $this->production), [
        'speaker' => 'Cas', 'character_id' => $id, 'scene_id' => $this->scene->id,
    ]);

    $choose($cassander->id)->assertOk()->assertJsonPath('speakers.0.aliases', ['Cas']);
    $choose($cassander->id)->assertOk();

    expect($elsewhere->fresh()->character_id)->toBe($cassander->id)
        ->and($here->fresh()->character_id)->toBeNull()
        ->and($spoken->fresh()->plain_text)->toBe('Cas, kijk eens goed');
    $choose(Character::factory()->for($this->production)->create()->id)->assertUnprocessable();
});

test('the text of a removed part stays, and open editors hear of it', function () {
    $part = $this->scene->parts()->create(['title' => 'Deel', 'position' => 0]);
    $a = text('Een', ['part_id' => $part->id]);
    $version = sync($this->govert, ['upserts' => [$a], 'places' => [placement($a)]])->assertJsonPath('blocks.0.part_id', $part->id)->json('version');

    $this->delete(route('productions.parts.destroy', [$this->production, $this->scene, $part]))->assertRedirect();

    sync($this->jolijn, ['since' => $version])->assertJsonPath('blocks.0.part_id', null);
    expect(script())->toBe(['Een']);
});

test('everyone in the production can open a scene', function () {
    Block::factory()->for($this->scene)->create(['plain_text' => 'Een']);
    $actor = ProductionMember::factory()->for($this->production)->create();

    $this->actingAs($actor->user)
        ->get(route('productions.scenes.show', [$this->production, $this->scene]))
        ->assertInertia(fn ($page) => $page
            ->component('productions/scene')
            ->where('sceneId', $this->scene->id)
            ->has('text.blocks', 1)
            ->has('speakers'));
});

test('an unknown speaker can become a new character', function () {
    $this->actingAs($this->govert->user)
        ->postJson(route('productions.speakers.store', $this->production), ['speaker' => 'Klant', 'character_id' => null])
        ->assertJsonPath('speakers.0.name', 'Klant');
});

test('a whole play fits in one save', function () {
    $blocks = array_map(fn (int $i) => text("Regel {$i}"), range(1, 2500));
    $places = array_map(fn (int $i) => placement($blocks[$i], $blocks[$i - 1] ?? null), array_keys($blocks));

    $start = microtime(true);
    sync($this->govert, ['upserts' => $blocks, 'places' => $places])->assertOk();

    expect($this->scene->blocks()->count())->toBe(2500)
        ->and($this->scene->blocks()->pluck('plain_text')->last())->toBe('Regel 2500')
        ->and(microtime(true) - $start)->toBeLessThan(10);
});
