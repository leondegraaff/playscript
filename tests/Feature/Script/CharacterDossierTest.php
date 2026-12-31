<?php

use App\Enums\DossierPart;
use App\Enums\MemberRole;
use App\Models\Block;
use App\Models\Character;
use App\Models\CharacterPart;
use App\Models\Generation;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\Scene;
use App\Support\IdeaUses;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;

beforeEach(function () {
    $this->production = Production::factory()->create();
    [$this->writer, $this->player] = array_map(
        fn (MemberRole $role) => ProductionMember::factory()->for($this->production)->role($role)->create(),
        [MemberRole::Writer, MemberRole::Actor],
    );
    $this->douwe = Character::factory()->for($this->production)->create(['name' => 'Douwe']);
    $this->actingAs($this->writer->user);
});

function savePart(string $kind, array $content, array $extra = []): TestResponse
{
    return test()->from(route('productions.characters.show', [test()->production, test()->douwe]))
        ->put(route('productions.character-parts.update', [test()->production, test()->douwe]), ['kind' => $kind, 'content' => $content, 'is_shared' => false, ...$extra]);
}

/** @return array<string, mixed> what is on the page of the character */
function dossier(string $prop, array $query = []): mixed
{
    return test()->get(route('productions.characters.show', [test()->production, test()->douwe, ...$query]))->assertOk()->inertiaProps($prop);
}

test('a writer fills in every part, and it stays as it was typed', function (string $kind, array $content, array $kept) {
    savePart($kind, $content)->assertSessionHasNoErrors();

    expect(dossier('parts'))->toHaveCount(1)
        ->and(dossier('parts.0'))->toMatchArray(['kind' => $kind, 'content' => $kept, 'is_shared' => false, 'version' => 1]);
})->with([
    'in short' => ['intro', ['text' => 'Broer van Hanna.', 'facts' => [['name' => 'Leeftijd', 'value' => '46'], ['name' => 'Beroep', 'value' => '']]], ['text' => 'Broer van Hanna.', 'facts' => [['name' => 'Leeftijd', 'value' => '46']]]],
    'traits' => ['traits', ['traits' => ['Koppig', 'Handig', 'Koppig', '']], ['traits' => ['Koppig', 'Handig'], 'text' => null]],
    'life' => ['life', ['moments' => [['when' => 'Kind', 'what' => 'Vaart'], ['when' => '', 'what' => '']]], ['moments' => [['when' => 'Kind', 'what' => 'Vaart', 'is_secret' => false]]]],
    'drive' => ['drive', ['wants' => 'Terug', 'other' => 'X'], ['wants' => 'Terug', 'stops' => null, 'fears' => null]],
    'arc' => ['arc', ['start' => 'Ontwijkt', 'end' => 'Blijft'], ['start' => 'Ontwijkt', 'end' => 'Blijft']],
    'voice' => ['voice', ['quote' => 'Komt goed.'], ['quote' => 'Komt goed.', 'text' => null]],
    'text' => ['background', ['text' => "Een.\n\nTwee."], ['text' => "Een.\n\nTwee."]],
]);

test('the parts are in a fixed order, and headings of their own in the order they were made', function () {
    foreach (['custom' => 'Muziek', 'secret' => null, 'intro' => null] as $kind => $title) {
        savePart($kind, ['text' => 'X'], ['title' => $title])->assertSessionHasNoErrors();
    }
    savePart('custom', ['text' => 'Y'], ['title' => 'Eten'])->assertSessionHasNoErrors();

    expect(array_map(fn (array $part) => $part['title'] ?? $part['kind'], dossier('parts')))->toBe(['intro', 'secret', 'Muziek', 'Eten'])
        ->and(array_column(DossierPart::cases(), 'value'))->toBe(['intro', 'traits', 'background', 'life', 'drive', 'arc', 'voice', 'appearance', 'habits', 'beliefs', 'facts', 'secret', 'custom']);
});

test('what does not fit is refused', function (string $kind, array $content, string $field, array $extra = []) {
    savePart($kind, $content, $extra)->assertSessionHasErrors($field);
    expect($this->douwe->parts()->exists())->toBeFalse();
})->with([
    'a long sentence' => ['intro', ['text' => str_repeat('a', 281)], 'content.text'],
    'a value without a name' => ['intro', ['facts' => [['name' => '', 'value' => '46']]], 'content.facts.0.name'],
    'too many moments' => ['life', ['moments' => array_fill(0, 51, ['when' => 'x'])], 'content.moments'],
    'an own heading without words' => ['custom', ['text' => 'X'], 'title'],
    'a shared secret' => ['secret', ['text' => 'X'], 'is_shared', ['is_shared' => true]],
    'an unknown part' => ['score', ['text' => 'X'], 'kind'],
]);

test('a player sees nothing of what is hidden, not even that it is there', function () {
    savePart('background', ['text' => 'Open'], ['is_shared' => true]);
    savePart('habits', ['text' => 'Dicht']);
    savePart('secret', ['text' => 'Dicht']);
    savePart('drive', ['wants' => 'Dicht']);
    savePart('life', ['moments' => [['when' => 'Kind', 'what' => 'Open'], ['when' => 'Dicht', 'what' => 'Dicht', 'is_secret' => true], ['when' => 'Nu', 'what' => 'Open']]], ['is_shared' => true]);
    // A writer who looks as a player gets the very same.
    $preview = dossier('parts', ['as' => 'player']);
    $card = fn () => $this->get(route('productions.characters.index', $this->production))->inertiaProps('characters.0');
    expect($card()['parts'])->toBe(5);

    $this->actingAs($this->player->user);
    $parts = dossier('parts');
    expect($parts)->toBe($preview)->toBe([
        ['title' => null, 'content' => ['text' => 'Open'], 'kind' => 'background'],
        ['title' => null, 'content' => ['moments' => [['when' => 'Kind', 'what' => 'Open'], ['when' => 'Nu', 'what' => 'Open']]], 'kind' => 'life'],
    ])->and($card()['parts'])->toBe(2)
        ->and($card())->not->toHaveKey('has_dossier')
        ->and(dossier('can_edit'))->toBeFalse()
        ->and(dossier('is_preview', ['as' => 'player']))->toBeFalse();
});

test('a life with only hidden moments is no part for a player', function () {
    savePart('life', ['moments' => [['when' => 'Kind', 'what' => 'Dicht', 'is_secret' => true]]], ['is_shared' => true]);
    savePart('intro', ['text' => 'Dicht']);
    $this->actingAs($this->player->user);

    expect(dossier('parts'))->toBe([])->and(dossier('character.summary'))->toBeNull();
});

test('two writers at once lose no text', function () {
    savePart('background', ['text' => 'Eerst']);
    $id = $this->douwe->parts()->sole()->id;
    savePart('background', ['text' => 'Van Noor'], ['id' => $id, 'version' => 1])->assertSessionHasNoErrors();

    savePart('background', ['text' => 'Van Daan'], ['id' => $id, 'version' => 1])->assertSessionHasErrors('version');
    expect(dossier('parts.0'))->toMatchArray(['content' => ['text' => 'Van Noor'], 'version' => 2]);
    // Two that both begin with the same part.
    savePart('background', ['text' => 'Van Iris'])->assertSessionHasErrors('version');
    // Another part is not in the way.
    savePart('habits', ['text' => 'Van Iris'])->assertSessionHasNoErrors();
    // After seeing it, the choice is theirs.
    savePart('background', ['text' => 'Samen'], ['id' => $id, 'version' => 2])->assertSessionHasNoErrors();
    expect(dossier('parts.0.content.text'))->toBe('Samen');

    $this->from('/')->delete(route('productions.character-parts.destroy', [$this->production, $this->douwe, $id]), ['version' => 2])->assertSessionHasErrors('version');
    $this->delete(route('productions.character-parts.destroy', [$this->production, $this->douwe, $id]), ['version' => 3])->assertSessionHasNoErrors();
    savePart('background', ['text' => 'Was nog open'], ['id' => $id, 'version' => 3])->assertSessionHasErrors('version');
    savePart('background', ['text' => 'Was nog open'])->assertSessionHasNoErrors();
    expect(CharacterPart::query()->where('kind', 'background')->sole()->content)->toBe(['text' => 'Was nog open']);
});

test('a heading that is gone comes back when the other still has text', function () {
    savePart('custom', ['text' => 'X'], ['title' => 'Eten']);
    $id = $this->douwe->parts()->sole()->id;
    $this->douwe->parts()->delete();

    savePart('custom', ['text' => 'Y'], ['title' => 'Eten', 'id' => $id, 'version' => 1])->assertSessionHasErrors('version');
    savePart('custom', ['text' => 'Y'], ['title' => 'Eten'])->assertSessionHasNoErrors();
    expect(dossier('parts.0.content.text'))->toBe('Y');
});

test('an empty part does not exist', function () {
    savePart('background', ['text' => 'X']);
    savePart('background', ['text' => ' '], ['version' => 1])->assertSessionHasNoErrors();
    savePart('traits', ['traits' => [''], 'text' => ''])->assertSessionHasNoErrors();
    savePart('custom', ['text' => ''], ['title' => ''])->assertSessionHasNoErrors();

    expect($this->douwe->parts()->exists())->toBeFalse();
});

test('sharing the dossier leaves out the secret and what nobody named', function () {
    foreach (['background', 'habits', 'secret'] as $kind) {
        savePart($kind, ['text' => 'X']);
    }
    $parts = $this->douwe->parts()->get()->keyBy(fn (CharacterPart $part) => $part->kind->value);

    $this->put(route('productions.character-parts.share', [$this->production, $this->douwe]), ['parts' => [$parts['background']->id, $parts['secret']->id]])->assertSessionHasNoErrors();

    expect($this->douwe->parts()->where('is_shared', true)->pluck('kind')->all())->toBe([DossierPart::Background]);
    // Whoever had it open does not hide it again without knowing.
    savePart('background', ['text' => 'Y'], ['version' => 1])->assertSessionHasErrors('version');
});

test('only whoever writes changes a dossier, and the others learn nothing from it', function () {
    savePart('habits', ['text' => 'X']);
    $part = $this->douwe->parts()->sole();
    $this->actingAs($this->player->user);

    savePart('background', ['text' => 'X'])->assertNotFound();
    $this->put(route('productions.character-parts.share', [$this->production, $this->douwe]), ['parts' => [$part->id]])->assertNotFound();
    foreach ([$part->id, $part->id + 1] as $id) {
        $this->delete(route('productions.character-parts.destroy', [$this->production, $this->douwe, $id]), ['version' => 1])->assertNotFound();
    }
    expect($part->fresh()->is_shared)->toBeFalse();
});

test('a closed production keeps its dossiers as they were', function () {
    savePart('habits', ['text' => 'X']);
    $this->production->forceFill(['closed_at' => now()])->save();

    savePart('background', ['text' => 'X'])->assertForbidden();
    expect(dossier('can_edit'))->toBeFalse()->and(dossier('parts'))->toHaveCount(1);
});

test('a character of the plan has no dossier for a player', function () {
    plannedScene($this->production)->plannedCharacters()->attach($this->douwe);
    expect(dossier('can_preview'))->toBeFalse();
    $this->get(route('productions.characters.show', [$this->production, $this->douwe, 'as' => 'player']))->assertNotFound();

    $this->actingAs($this->player->user)->get(route('productions.characters.show', [$this->production, $this->douwe]))->assertNotFound();
});

test('a dossier of another production is not found', function () {
    $other = Character::factory()->create();
    $this->get(route('productions.characters.show', [$this->production, $other]))->assertNotFound();
});

test('what became of an idea stays once there is a dossier', function () {
    $idea = ideaBy($this->writer, 'Een broer');
    $this->post(route('productions.characters.store', $this->production), ['name' => 'Wim', 'kind' => 'supporting', 'idea' => $idea->id])->assertSessionHasNoErrors();
    $wim = $this->production->characters()->firstWhere('name', 'Wim');
    $canUndo = fn () => IdeaUses::byIdea($this->production)[$idea->id][0]['can_undo'];
    expect($canUndo())->toBeTrue();

    $wim->parts()->create(['production_id' => $this->production->id, 'kind' => 'habits', 'content' => ['text' => 'X']]);
    expect($canUndo())->toBeFalse();
});

test('the dossier goes with the character', function () {
    savePart('habits', ['text' => 'X']);
    expect(dossier('character.has_dossier'))->toBeTrue();
    $this->delete(route('productions.characters.destroy', [$this->production, $this->douwe]))->assertRedirect(route('productions.characters.index', $this->production));

    expect(CharacterPart::query()->exists())->toBeFalse();
});

test('a character with lines keeps its dossier', function () {
    Block::factory()->for(startedScene($this->production, '1'))->create(['type' => 'dialogue', 'character_id' => $this->douwe->id]);
    savePart('habits', ['text' => 'X']);
    $this->from('/')->delete(route('productions.characters.destroy', [$this->production, $this->douwe]))->assertSessionHasErrors('character');

    expect($this->douwe->parts()->count())->toBe(1);
});

/** @return string the address of the new image */
function addImage(): string
{
    test()->post(route('productions.character-images.store', [test()->production, test()->douwe]), ['photo' => UploadedFile::fake()->image('x.jpg')])->assertSessionHasNoErrors();

    return route('productions.character-images.show', [test()->production, test()->douwe, test()->douwe->images()->reorder('id', 'desc')->firstOrFail()]);
}

test('an image is hidden until it is shared, also by its address', function () {
    Storage::fake();
    $address = addImage();
    $image = $this->douwe->images()->sole();
    $save = fn (array $data) => $this->patch(route('productions.character-images.update', [$this->production, $this->douwe, $image]), $data);
    $save(['caption' => 'Aan boord', 'is_shared' => false, 'is_portrait' => true])->assertSessionHasNoErrors();
    $this->get($address)->assertOk();
    expect(dossier('images.0'))->toMatchArray(['caption' => 'Aan boord', 'is_shared' => false, 'is_portrait' => true])
        ->and(dossier('character.portrait'))->not->toBeNull()
        ->and(dossier('images', ['as' => 'player']))->toBe([]);

    $this->actingAs($this->player->user);
    $this->get($address)->assertNotFound();
    expect(dossier('images'))->toBe([])->and(dossier('character.portrait'))->toBeNull();
    $save(['is_shared' => true, 'is_portrait' => true])->assertNotFound();

    $this->actingAs($this->writer->user);
    $save(['is_shared' => true, 'is_portrait' => true])->assertSessionHasNoErrors();
    $this->actingAs($this->player->user)->get($address)->assertOk();
    $url = parse_url($address, PHP_URL_PATH);
    expect(dossier('images'))->toBe([['url' => $url, 'caption' => null]])->and(dossier('character.portrait'))->toBe($url);

    // A character of the plan has nothing to see, whatever is shared.
    plannedScene($this->production)->plannedCharacters()->attach($this->douwe);
    $this->get($address)->assertNotFound();
});

test('there is one portrait, and twelve images at most', function () {
    Storage::fake();
    foreach (range(1, 12) as $i) {
        addImage();
    }
    foreach ($this->douwe->images()->limit(2)->get() as $image) {
        $this->patch(route('productions.character-images.update', [$this->production, $this->douwe, $image]), ['is_shared' => false, 'is_portrait' => true]);
    }
    expect($this->douwe->images()->where('is_portrait', true)->sole()->position)->toBe(2);

    $store = fn (UploadedFile $file) => $this->post(route('productions.character-images.store', [$this->production, $this->douwe]), ['photo' => $file]);
    $store(UploadedFile::fake()->image('x.jpg'))->assertSessionHasErrors('photo');
    $this->douwe->images()->firstOrFail()->delete();
    $store(UploadedFile::fake()->create('x.pdf', 10, 'application/pdf'))->assertSessionHasErrors('photo');
    expect(Storage::allFiles())->toHaveCount(12);
});

test('no file is left behind', function () {
    Storage::fake();
    addImage();
    addImage();
    $this->delete(route('productions.character-images.destroy', [$this->production, $this->douwe, $this->douwe->images()->firstOrFail()]))->assertSessionHasNoErrors();
    expect(Storage::allFiles())->toHaveCount(1);

    $this->delete(route('productions.characters.destroy', [$this->production, $this->douwe]))->assertSessionHasNoErrors();
    expect(Storage::allFiles())->toBe([]);
});

/** A line in a scene, of twelve words. */
function lineIn(Scene $scene, Character $character): Block
{
    return Block::factory()->for($scene)->create([
        'type' => 'dialogue', 'character_id' => $character->id, 'position' => $scene->blocks()->count(), 'plain_text' => implode(' ', array_fill(0, 12, 'woord')),
    ]);
}

test('the scenes and lines follow the script, and only a writer sees the plan', function () {
    $this->production->update(['reading_wpm' => 60]);
    [$hanna, $vera] = array_map(fn (string $name) => Character::factory()->for($this->production)->create(['name' => $name]), ['Hanna', 'Vera']);
    [$one, $two] = [startedScene($this->production, '1'), startedScene($this->production, '2')];
    lineIn($one, $this->douwe);
    $line = lineIn($one, $this->douwe);
    lineIn($one, $hanna);
    lineIn($two, $hanna);
    // A sketch without text has the plan for who is in it.
    startedScene($this->production, '3')->plannedCharacters()->attach([$this->douwe->id, $vera->id]);
    $planned = plannedScene($this->production, null, ['title' => 'Later']);
    $planned->plannedCharacters()->attach([$this->douwe->id, $vera->id]);
    $isIn = fn () => array_column(dossier('scenes'), 'is_in', 'title');

    expect($isIn())->toBe(['Scene 1' => true, 'Scene 2' => false, 'Scene 3' => true, 'Later' => true])
        ->and(array_column(dossier('scenes'), 'is_planned'))->toBe([false, false, true, true])
        ->and(dossier('text'))->toBe(['lines' => 2, 'seconds' => 24])
        ->and(dossier('together'))->toBe([['name' => 'Vera', 'count' => 2], ['name' => 'Hanna', 'count' => 1]]);

    $preview = dossier('scenes', ['as' => 'player']);
    $this->actingAs($this->player->user);
    expect($isIn())->toBe(['Scene 1' => true, 'Scene 2' => false, 'Scene 3' => false])
        ->and(dossier('scenes'))->toBe($preview)
        ->and(dossier('scenes.0'))->not->toHaveKeys(['is_planned', 'is_started'])
        ->and(dossier('together'))->toBe([['name' => 'Hanna', 'count' => 1]]);

    // A change in the script is there at once.
    $line->update(['character_id' => $hanna->id]);
    lineIn($two, $this->douwe);
    expect($isIn()['Scene 2'])->toBeTrue()->and(dossier('text.lines'))->toBe(2)->and(dossier('together.0'))->toBe(['name' => 'Hanna', 'count' => 2]);
});

test('what goes with a character comes from the other lists', function () {
    $kist = Prop::factory()->for($this->production)->create(['name' => 'Kist']);
    $line = lineIn(startedScene($this->production, '1'), $this->douwe);
    foreach ([(string) Str::uuid(), (string) Str::uuid()] as $mark) {
        $line->annotations()->create(['mark_id' => $mark, 'type' => 'prop', 'subject_type' => 'prop', 'subject_id' => $kist->id, 'text' => 'kist']);
    }
    $other = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create(['display_name' => 'Joris']);
    $looks = array_map(function (ProductionMember $member) {
        $casting = $this->douwe->castings()->create(['production_member_id' => $member->id, 'generation_id' => Generation::factory()->for($this->production)->create()->id]);

        return $this->production->looks()->where('casting_id', $casting->id)->sole()->id;
    }, [$this->player, $other]);
    $idea = ideaBy($this->writer, 'Een broer');
    $hang = fn (array $on) => $this->post(route('productions.idea-uses.store', [$this->production, $idea]), $on);
    $hang([])->assertSessionHasErrors();
    $hang(['character' => Character::factory()->create()->id])->assertNotFound();
    $hang(['character' => $this->douwe->id])->assertSessionHasNoErrors();

    expect(dossier('props'))->toBe(['Kist'])
        ->and(array_column(dossier('looks'), 'id'))->toBe($looks)
        ->and(dossier('ideas'))->toBe([['id' => $idea->id, 'text' => 'Een broer', 'url' => null]])
        ->and(dossier('players'))->toHaveCount(2)
        ->and(dossier('looks', ['as' => 'player']))->toBe([])
        ->and(dossier('ideas', ['as' => 'player']))->toBe([]);

    $this->actingAs($this->player->user);
    expect(array_column(dossier('looks'), 'id'))->toBe([$looks[0]])->and(dossier('ideas'))->toBe([])->and(dossier('props'))->toBe(['Kist']);
});

test('a player finds the own dossier on the dashboard', function () {
    savePart('intro', ['text' => 'Broer van Hanna.']);
    $this->douwe->castings()->create(['production_member_id' => $this->player->id]);
    $roles = fn () => $this->get(route('productions.show', $this->production))->inertiaProps('roles');
    expect($roles())->toBe([]);

    $this->actingAs($this->player->user);
    expect($roles())->toHaveCount(1)->and($roles()[0])->toMatchArray(['name' => 'Douwe', 'summary' => null]);
});

test('a relation is there once for both, and hidden until it is shared', function () {
    $hanna = Character::factory()->for($this->production)->create(['name' => 'Hanna']);
    $store = fn (array $data) => $this->post(route('productions.relations.store', $this->production), ['kind' => 'family', 'label' => 'Broer en zus', 'is_shared' => false, ...$data]);
    $store(['character_id' => $hanna->id, 'other_character_id' => $this->douwe->id, 'end_kind' => 'conflict', 'end_label' => 'Geen contact'])->assertSessionHasNoErrors();
    $store(['character_id' => $this->douwe->id, 'other_character_id' => $hanna->id, 'kind' => 'work', 'label' => 'Varen samen', 'is_shared' => true])->assertSessionHasNoErrors();
    $web = fn (string $prop, array $query = []) => $this->get(route('productions.relations.index', [$this->production, ...$query]))->assertOk()->inertiaProps($prop);

    expect($web('relations'))->toHaveCount(2)
        ->and($web('relations.0'))->toMatchArray(['a' => $this->douwe->id, 'b' => $hanna->id, 'kind' => 'family', 'label' => 'Broer en zus', 'end_kind' => 'conflict', 'end_label' => 'Geen contact', 'is_shared' => false])
        ->and(dossier('relations'))->toBe($web('relations'));

    $shared = [['a' => $this->douwe->id, 'b' => $hanna->id, 'kind' => 'work', 'label' => 'Varen samen', 'end_kind' => null, 'end_label' => null]];
    expect($web('relations', ['as' => 'player']))->toBe($shared);
    $this->actingAs($this->player->user);
    expect($web('relations'))->toBe($shared)->and(dossier('relations'))->toBe($shared)->and($web('can_edit'))->toBeFalse();
    $store(['character_id' => $this->douwe->id, 'other_character_id' => $hanna->id])->assertNotFound();

    // With someone of the plan it is unknown, also when it is shared.
    plannedScene($this->production)->plannedCharacters()->attach($hanna);
    expect($web('relations'))->toBe([])->and(array_column($web('people'), 'name'))->toBe(['Douwe']);
});

test('a relation is between two different characters of this production', function () {
    $foreign = Character::factory()->create();
    $store = fn (array $data) => $this->post(route('productions.relations.store', $this->production), ['character_id' => $this->douwe->id, 'kind' => 'family', 'label' => 'X', 'is_shared' => false, ...$data]);
    $store(['other_character_id' => $this->douwe->id])->assertSessionHasErrors('other_character_id');
    $store(['other_character_id' => $foreign->id])->assertSessionHasErrors('other_character_id');
    $hanna = Character::factory()->for($this->production)->create();
    $store(['other_character_id' => $hanna->id, 'kind' => 'unknown'])->assertSessionHasErrors('kind');
    $store(['other_character_id' => $hanna->id])->assertSessionHasNoErrors();

    $relation = $this->production->characterRelations()->sole();
    $this->patch(route('productions.relations.update', [$this->production, $relation]), ['character_id' => $hanna->id, 'other_character_id' => $this->douwe->id, 'kind' => 'love', 'label' => 'Y', 'is_shared' => true])->assertSessionHasNoErrors();
    expect($relation->refresh()->only('character_id', 'label', 'is_shared'))->toBe(['character_id' => $this->douwe->id, 'label' => 'Y', 'is_shared' => true]);
    expect(dossier('character.has_dossier'))->toBeTrue();

    $this->delete(route('productions.relations.destroy', [$this->production, $relation]))->assertSessionHasNoErrors();
    expect($this->production->characterRelations()->exists())->toBeFalse();
});

test('who is on stage together follows the script, and the plan only for a writer', function () {
    [$hanna, $vera] = array_map(fn (string $name) => Character::factory()->for($this->production)->create(['name' => $name]), ['Hanna', 'Vera']);
    foreach (['1', '2'] as $number) {
        $scene = startedScene($this->production, $number);
        lineIn($scene, $hanna);
        lineIn($scene, $this->douwe);
    }
    lineIn($scene, $vera);
    plannedScene($this->production)->plannedCharacters()->attach([$hanna->id, $this->douwe->id]);
    $counts = fn () => array_map(fn (array $pair) => [$pair['a'], $pair['b'], $pair['count']], $this->get(route('productions.relations.index', $this->production))->inertiaProps('pairs'));

    expect($counts())->toBe([[$this->douwe->id, $hanna->id, 3], [$this->douwe->id, $vera->id, 1], [$hanna->id, $vera->id, 1]]);
    $this->actingAs($this->player->user);
    expect($counts())->toBe([[$this->douwe->id, $hanna->id, 2], [$this->douwe->id, $vera->id, 1], [$hanna->id, $vera->id, 1]]);
});

test('the note of a player is for that player and the director only', function () {
    $other = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
    $director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $outsider = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
    foreach ([$this->player, $other] as $member) {
        $this->douwe->castings()->create(['production_member_id' => $member->id, 'generation_id' => Generation::factory()->for($this->production)->create()->id]);
    }
    $url = route('productions.character-notes.update', [$this->production, $this->douwe]);
    $notes = function (ProductionMember $member, array $query = []) {
        $this->actingAs($member->user);

        return dossier('notes', $query);
    };

    $this->actingAs($this->player->user)->put($url, ['body' => 'Hij liegt.'])->assertSessionHasNoErrors();
    $this->put($url, ['body' => ''])->assertSessionHasErrors('body');
    $this->actingAs($outsider->user)->put($url, ['body' => 'X'])->assertNotFound();
    $this->actingAs($director->user)->put($url, ['body' => 'X'])->assertNotFound();
    $this->delete($url)->assertSessionHasNoErrors();

    $nothing = ['own' => null, 'can_write' => false, 'players' => []];
    expect($notes($this->player))->toBe(['own' => 'Hij liegt.', 'can_write' => true, 'players' => []])
        ->and($notes($other))->toBe([...$nothing, 'can_write' => true])
        ->and($notes($outsider))->toBe($nothing)
        ->and($notes($this->writer))->toBe($nothing)
        ->and($notes($director))->toBe([...$nothing, 'players' => [['name' => $this->player->display_name, 'body' => 'Hij liegt.']]])
        ->and($notes($director, ['as' => 'player']))->toBe($nothing);

    // Without the role it is only the player's own, to read and to remove.
    $this->douwe->castings()->where('production_member_id', $this->player->id)->delete();
    expect($notes($director))->toBe($nothing)->and($notes($this->player))->toBe([...$nothing, 'own' => 'Hij liegt.']);
    $this->put($url, ['body' => 'Y'])->assertNotFound();
    $this->production->forceFill(['closed_at' => now()])->save();
    $this->actingAs($other->user)->put($url, ['body' => 'Y'])->assertForbidden();
    $this->actingAs($this->player->user)->delete($url)->assertSessionHasNoErrors();
    expect($this->douwe->notes()->count())->toBe(0);
});

test('a note leaves with its player', function () {
    $this->douwe->castings()->create(['production_member_id' => $this->player->id]);
    $this->douwe->notes()->create(['production_member_id' => $this->player->id, 'body' => 'X']);
    expect(dossier('character.has_dossier'))->toBeTrue();
    $this->player->delete();
    expect($this->douwe->notes()->count())->toBe(0);
});

test('on paper is what a player may know, unless a writer asks for more', function () {
    savePart('intro', ['text' => 'Houdt het bootje drijvend.'], ['is_shared' => true]);
    savePart('background', ['text' => 'VerborgenAchtergrond']);
    savePart('life', ['moments' => [['when' => 'Kind', 'what' => 'Leert varen', 'is_secret' => false], ['when' => 'Later', 'what' => 'VerborgenMoment', 'is_secret' => true]]], ['is_shared' => true]);
    $hanna = Character::factory()->for($this->production)->create(['name' => 'Hanna']);
    foreach (['Varen samen' => true, 'VerborgenRelatie' => false] as $label => $isShared) {
        $this->production->characterRelations()->create(['character_id' => $this->douwe->id, 'other_character_id' => $hanna->id, 'kind' => 'work', 'label' => $label, 'is_shared' => $isShared]);
    }
    $this->douwe->castings()->create(['production_member_id' => $this->player->id]);
    $this->douwe->notes()->create(['production_member_id' => $this->player->id, 'body' => 'MijnNotitie']);
    $planned = Character::factory()->for($this->production)->create(['name' => 'AlleenGepland']);
    plannedScene($this->production)->plannedCharacters()->attach($planned);
    $print = fn (array $options = []) => $this->get(route('productions.print.show', [$this->production, 'dossier', ...$options]));
    $hidden = ['VerborgenAchtergrond', 'VerborgenMoment', 'VerborgenRelatie', 'AlleenGepland', 'Alleen schrijvers en regie', 'MijnNotitie'];
    $open = ['Houdt het bootje drijvend.', 'Leert varen', 'Varen samen', 'Hanna'];

    $print()->assertOk()->assertSee($open)->assertDontSee($hidden);
    $print(['character' => $this->douwe->id])->assertOk()->assertSee($open);
    $print(['character' => $planned->id])->assertNotFound();
    $print(['character' => $planned->id, 'hidden' => 1])->assertOk();
    $print(['hidden' => 1])->assertSee([...$open, ...array_slice($hidden, 0, 5)])->assertDontSee('MijnNotitie');

    // Asking is not enough for whoever does not write.
    $this->actingAs($this->player->user);
    $print(['hidden' => 1])->assertOk()->assertSee($open)->assertDontSee($hidden);
    $print(['character' => $planned->id, 'hidden' => 1])->assertNotFound();
});
