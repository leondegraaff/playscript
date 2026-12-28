<?php

use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;

beforeEach(function () {
    $this->production = Production::factory()->create();
    $this->director = ProductionMember::factory()->for($this->production)->role(MemberRole::Director)->create();
    $this->actingAs($this->director->user);
});

function addCharacter(string $name, string $aliases = '', string $kind = 'lead')
{
    return test()->post(route('productions.characters.store', test()->production), compact('name', 'aliases', 'kind'));
}

function cast(Character $character, ?int $generation, ?int $member)
{
    return test()->put(route('productions.castings.update', test()->production), [
        'character_id' => $character->id, 'generation_id' => $generation, 'production_member_id' => $member,
    ]);
}

test('five characters each have four players, in generations A to D', function () {
    foreach (['a', 'B', 'C', 'D'] as $letter) {
        $this->post(route('productions.generations.store', $this->production), ['letter' => $letter, 'label' => ''])->assertSessionHasNoErrors();
    }

    foreach (['Marilou', 'Nadine', 'Jolien', 'Percy', 'Cassander'] as $name) {
        addCharacter($name)->assertSessionHasNoErrors();
    }

    $generations = $this->production->generations()->get();
    expect($generations->pluck('letter')->all())->toBe(['A', 'B', 'C', 'D']);

    foreach ($this->production->characters()->get() as $character) {
        foreach ($generations as $generation) {
            $player = ProductionMember::factory()->for($this->production)->create();
            cast($character, $generation->id, $player->id)->assertSessionHasNoErrors();
        }
    }

    expect($this->production->characters()->withCount('castings')->pluck('castings_count')->all())->toBe([4, 4, 4, 4, 4]);
});

test('one player has three characters', function () {
    $player = ProductionMember::factory()->for($this->production)->create();

    foreach (['Aleid', 'Loes', 'Annabel'] as $name) {
        addCharacter($name, kind: 'supporting');
        cast($this->production->characters()->where('name', $name)->sole(), null, $player->id)->assertSessionHasNoErrors();
    }

    expect(Casting::query()->where('production_member_id', $player->id)->count())->toBe(3);
});

test('a place holds one player, also without a generation', function () {
    $character = Character::factory()->for($this->production)->create();
    [$first, $second] = ProductionMember::factory(2)->for($this->production)->create();

    cast($character, null, $first->id);
    cast($character, null, $second->id);
    expect($character->castings()->sole()->production_member_id)->toBe($second->id);

    cast($character, null, null);
    expect($character->castings()->count())->toBe(0);
});

test('Cas is an alias of Cassander and cannot belong to someone else', function () {
    addCharacter('Cassander', 'Cas, Cas , Koos')->assertSessionHasNoErrors();
    expect($this->production->characters()->sole()->aliases->pluck('alias')->all())->toBe(['Cas', 'Koos']);

    addCharacter('Corine', 'cas')->assertSessionHasErrors(['aliases' => 'cas is al in gebruik bij Cassander.']);
    addCharacter('CAS')->assertSessionHasErrors('name');
    addCharacter('Percy', 'cassander')->assertSessionHasErrors('aliases');
    expect($this->production->characters()->count())->toBe(1);

    $this->patch(route('productions.characters.update', [$this->production, $this->production->characters()->sole()]), [
        'name' => 'Cassander', 'aliases' => 'Koos, Nelis', 'kind' => 'lead',
    ])->assertSessionHasNoErrors();
    addCharacter('Cas')->assertSessionHasNoErrors();
});

test('names are free in another production', function () {
    addCharacter('Cassander', 'Cas');
    $other = ProductionMember::factory()->role(MemberRole::Admin)->create();

    $this->actingAs($other->user)
        ->post(route('productions.characters.store', $other->production), ['name' => 'Cas', 'kind' => 'lead'])
        ->assertSessionHasNoErrors();
});

test('nothing from another production can be cast or changed', function () {
    $character = Character::factory()->for($this->production)->create();
    $foreign = Character::factory()->create();
    $stranger = ProductionMember::factory()->create();

    cast($foreign, null, $this->director->id)->assertSessionHasErrors('character_id');
    cast($character, null, $stranger->id)->assertSessionHasErrors('production_member_id');
    $this->patch(route('productions.characters.update', [$this->production, $foreign]), ['name' => 'X', 'kind' => 'lead'])->assertNotFound();
    $this->delete(route('productions.characters.destroy', [$this->production, $foreign]))->assertNotFound();
});

test('a writer changes characters but not the cast, an actor neither', function () {
    $character = Character::factory()->for($this->production)->create();
    $writer = ProductionMember::factory()->for($this->production)->role(MemberRole::Writer)->create();
    $actor = ProductionMember::factory()->for($this->production)->create();

    $this->actingAs($writer->user);
    addCharacter('Goof')->assertRedirect();
    cast($character, null, $actor->id)->assertForbidden();

    $this->actingAs($actor->user);
    $this->get(route('productions.characters.index', $this->production))->assertOk();
    addCharacter('Klant')->assertForbidden();
    $this->post(route('productions.generations.store', $this->production), ['letter' => 'A'])->assertForbidden();
});
