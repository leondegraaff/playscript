<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\Scene;
use App\Support\AnnotationIndex;
use App\Support\SceneSummary;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->scene = Scene::factory()->for($this->production)->create();
    $this->writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
});

function mark(string $kind, array $attrs = []): array
{
    return ['type' => 'annotation', 'attrs' => ['id' => (string) Str::uuid(), 'kind' => $kind, 'subjects' => [], 'direction' => null, 'note' => null, ...$attrs]];
}

/** Text with a mark on every array: written('Komt op met ', ['een band', mark('prop')]). */
function written(string|array ...$pieces): array
{
    return array_map(fn ($piece) => is_string($piece)
        ? ['type' => 'text', 'text' => $piece]
        : ['type' => 'text', 'text' => $piece[0], 'marks' => array_slice($piece, 1)], $pieces);
}

function annotate(ProductionMember $member, Block $block, array $content, array $extra = [])
{
    return test()->actingAs($member->user)->postJson(
        route('productions.scenes.sync', [$block->scene->production, $block->scene]),
        ['client' => "tab-{$member->id}", 'since' => 0, 'upserts' => [[
            'uid' => $block->uid, 'base' => $block->fresh()->version, 'type' => $block->type->value, 'character_id' => $block->character_id,
            'speaker' => $block->speaker, 'literal' => $block->is_literal, 'part_id' => $block->scene_part_id, 'content' => $content, ...$extra,
        ]]],
    );
}

/** The same with every key in another place. */
function turned(array $value): array
{
    return array_map(fn ($item) => is_array($item) ? turned($item) : $item, array_is_list($value) ? $value : array_reverse($value, true));
}

function line(Scene $scene, string $text, array $extra = []): Block
{
    return Block::factory()->for($scene)->create(['content' => written($text), 'plain_text' => $text, ...$extra])->fresh();
}

test('a marked prop is in the list of its scene, with who uses it', function () {
    $marilou = Character::factory()->for($this->production)->create(['name' => 'Marilou']);
    $nadine = Character::factory()->for($this->production)->create(['name' => 'Nadine']);
    $prop = Prop::factory()->for($this->production)->create(['name' => 'Twee stapels platen']);
    $block = line($this->scene, 'Marilou en Nadine komen allebei op met een stapel platen.', ['type' => 'direction']);

    annotate($this->writer, $block, written(
        ['Marilou en Nadine komen allebei op', mark('entrance', ['subjects' => [$marilou->id, $nadine->id], 'direction' => 'on'])],
        ' met ',
        ['een stapel platen', mark('prop', ['subjects' => [$prop->id]])],
        '.',
    ))
        ->assertOk()
        ->assertJsonPath('summary.props.0.name', 'Twee stapels platen')
        ->assertJsonPath('summary.on_stage', ['Marilou', 'Nadine']);

    expect(SceneSummary::of($this->scene)->props())->toBe([
        ['id' => $prop->id, 'name' => 'Twee stapels platen', 'mentions' => 1, 'used_by' => [$marilou->id, $nadine->id]],
    ])
        ->and(Annotation::query()->where('type', 'entrance')->count())->toBe(2)
        ->and(Annotation::query()->where('type', 'prop')->sole()->text)->toBe('een stapel platen');
});

test('the same key in two scenes is one prop with two mentions', function () {
    $key = Prop::factory()->for($this->production)->create(['name' => 'Sleutel']);
    $fourth = Scene::factory()->for($this->production)->create(['number' => '4']);

    foreach ([$this->scene, $fourth] as $scene) {
        annotate($this->writer, line($scene, 'De sleutel.'), written('De ', ['sleutel', mark('prop', ['subjects' => [$key->id]])], '.'))->assertOk();
    }

    $this->get(route('productions.props.index', $this->production))
        ->assertInertia(fn ($page) => $page->has('props', 1)->has('props.0.uses', 2)->where('props.0.uses.1.scene.number', '4'));

    $this->from('/')->delete(route('productions.props.destroy', [$this->production, $key]))->assertSessionHasErrors('prop');
});

test('a department may place only its own marks', function (Department $department, array $allowed) {
    $member = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, $department)->create();

    foreach (['entrance', 'prop', 'set', 'light', 'sound', 'music', 'question'] as $kind) {
        annotate($member, line($this->scene, 'Het licht gaat uit.'), written(['Het licht', mark($kind)], ' gaat uit.'))
            ->assertStatus(in_array($kind, $allowed, true) ? 200 : 403);
    }

    expect(Annotation::query()->pluck('type')->map->value->all())->toBe($allowed);
})->with([
    [Department::Tech, ['light', 'sound', 'music']],
    [Department::Set, ['set']],
    [Department::Props, ['prop']],
]);

test('a department leaves the words and the marks of others alone', function () {
    $tech = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create();
    $prop = mark('prop');
    $block = line($this->scene, 'De lamp gaat uit.', ['content' => written('De ', ['lamp', $prop], ' gaat uit.')]);

    annotate($tech, $block, written('De ', ['lamp', $prop, mark('light')], ' gaat uit.'))->assertOk();
    annotate($tech, $block, written('De ', ['lamp', $prop], ' gaat aan.'))->assertForbidden();
    annotate($tech, $block, written('De lamp gaat uit.'))->assertForbidden();
    annotate($tech, $block, written('De ', ['lamp', $prop], ' gaat uit.'), ['type' => 'heading'])->assertForbidden();
    annotate($tech, $block, written('Nieuw'), ['uid' => (string) Str::uuid()])->assertForbidden();
    annotate($tech, $block, written('De ', ['lamp', $prop], ' gaat uit.'))->assertOk();

    expect($block->fresh()->plain_text)->toBe('De lamp gaat uit.');
});

test('a database may give stored text back with its keys in another order', function () {
    $tech = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create();
    $prop = mark('prop');
    $content = written('De ', ['lamp', $prop]);
    $block = line($this->scene, 'De lamp', ['content' => $content]);
    $block->update(['content' => turned($content), 'last_client' => 'someone']);

    annotate($tech, $block, written('De ', ['lamp', $prop, mark('light')]))->assertOk()->assertJsonPath('refused', []);

    // The same text on an old version is no conflict either.
    $block->update(['content' => turned($content), 'last_client' => 'someone', 'version' => 9]);
    annotate($tech, $block, $content, ['base' => 1])->assertOk()->assertJsonPath('refused', []);
});

test('a player may not mark anything', function () {
    $actor = ProductionMember::factory()->for($this->production)->create();

    annotate($actor, line($this->scene, 'Tekst'), written(['Tekst', mark('question')]))->assertForbidden();
});

test('an open question counts, and the index can be rebuilt from the text', function () {
    $question = mark('question');
    $block = line($this->scene, '(welke lamp past hier?)');
    annotate($this->writer, $block, written(['(welke lamp ', $question], ['past hier?)', $question, ['type' => 'bold']]))
        ->assertJsonPath('summary.questions', ['(welke lamp past hier?)']);

    $this->get(route('productions.show', $this->production))
        ->assertInertia(fn ($page) => $page->where('questions.0.text', '(welke lamp past hier?)'));

    $columns = ['block_id', 'mark_id', 'type', 'text', 'subject_type', 'subject_id', 'data'];
    $before = Annotation::query()->get($columns)->toArray();
    Annotation::query()->delete();
    AnnotationIndex::rebuild($this->scene);
    expect(Annotation::query()->get($columns)->toArray())->toBe($before)->toHaveCount(1);
});

test('a cue is called by its note', function () {
    annotate($this->writer, line($this->scene, 'De band valt in.'), written(['De band valt in.', mark('music', ['note' => 'Avondlied, zacht'])]))
        ->assertJsonPath('summary.music', ['Avondlied, zacht']);
});

test('strange marks are refused', function (array $attrs) {
    annotate($this->writer, line($this->scene, 'Tekst'), written(['Tekst', mark('prop', $attrs)]))->assertUnprocessable();
})->with([
    [['kind' => 'laser']],
    [['id' => 'geen-uuid']],
    [['subjects' => ['1']]],
    [['direction' => 'omhoog']],
    [['note' => str_repeat('a', 256)]],
]);

test('a character who only comes on cannot be removed', function () {
    $klant = Character::factory()->for($this->production)->create(['name' => 'Klant']);
    annotate($this->writer, line($this->scene, 'De klant vertrekt.'), written(['De klant vertrekt.', mark('entrance', ['subjects' => [$klant->id], 'direction' => 'off'])]));

    $this->from('/')->delete(route('productions.characters.destroy', [$this->production, $klant]))->assertSessionHasErrors('character');
});
