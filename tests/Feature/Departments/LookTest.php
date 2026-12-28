<?php

use App\Enums\Acquire;
use App\Enums\BlockType;
use App\Enums\Department;
use App\Enums\LookItemStatus;
use App\Enums\MemberRole;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Look;
use App\Models\LookItem;
use App\Models\LookPhoto;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Support\Appearances;
use App\Support\DepartmentProgress;
use App\Support\RunningOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake();
    $this->travelTo('2026-11-14 12:00');
    $this->production = Production::factory()->create();
    $person = fn (string $name, MemberRole $role, ?Department $department = null) => ProductionMember::factory()
        ->for($this->production)->role($role, $department)->create(['display_name' => $name]);
    $this->director = $person('Regie', MemberRole::Director);
    $this->mila = $person('Mila', MemberRole::Department, Department::Wardrobe);
    $this->ruth = $person('Ruth', MemberRole::Actor);
    $this->jurre = $person('Jurre', MemberRole::Actor);

    foreach (['8', '12'] as $number) {
        $scene = Scene::factory()->for($this->production)->create(['number' => $number]);
        RunningOrder::insert($this->production, $scene, null);
        $this->{"scene{$number}"} = $scene;

        foreach (range(1, 3) as $position) {
            $scene->parts()->create(['title' => "Deel {$position}", 'position' => $position]);
        }
    }
});

/** Casts a new character through the page, as the director does. */
function castAs(string $name, ProductionMember $member): Look
{
    $character = Character::factory()->for(test()->production)->create(['name' => $name]);
    recast($character, $member);

    return Casting::query()->where('character_id', $character->id)->sole()->look;
}

function recast(Character $character, ?ProductionMember $member): void
{
    test()->actingAs(test()->director->user)
        ->put(route('productions.castings.update', test()->production), ['character_id' => $character->id, 'production_member_id' => $member?->id])
        ->assertSessionHasNoErrors();
}

function speaks(Scene $scene, ?int $part, Look $look): void
{
    $scene->blocks()->create([
        'uid' => (string) Str::uuid(), 'type' => BlockType::Dialogue, 'position' => $scene->blocks()->count(),
        'character_id' => $look->casting->character_id, 'scene_part_id' => $part === null ? null : $scene->parts[$part - 1]->id,
        'content' => [], 'plain_text' => 'Woorden', 'version' => 1,
    ]);
}

function addLookPhoto(Look $look): LookPhoto
{
    test()->actingAs(test()->mila->user)
        ->post(route('productions.looks.photos.store', [test()->production, $look]), ['photo' => UploadedFile::fake()->image('look.jpg')])
        ->assertSessionHasNoErrors();

    return $look->photos()->latest('id')->first();
}

test('a role with a player has a look, and it knows its scenes from the script', function () {
    $annabel = castAs('Annabel', $this->ruth);
    $loes = castAs('Loes', $this->ruth);
    speaks($this->scene8, 1, $loes);
    speaks($this->scene8, 3, $annabel);
    speaks($this->scene12, 2, $annabel);

    $looks = $this->actingAs($this->ruth->user)->get(route('productions.looks.mine', $this->production))->assertOk()->inertiaProps('looks');

    // In the order of the evening.
    expect(array_column($looks, 'scenes', 'name'))->toBe([
        'Loes' => 'Scène 8, deel 1',
        'Annabel' => 'Scène 8, deel 3 en scène 12, deel 2',
    ]);

    // Outside the parts it is simply the scene.
    speaks($this->scene8, null, $loes);
    expect((new Appearances($this->production))->label($loes->casting))->toBe('Scène 8');
});

test('castings from before there were looks get one', function () {
    $look = castAs('Annabel', $this->ruth);
    $castingId = $look->casting_id;
    $migration = require database_path('migrations/2027_01_18_000000_create_looks_tables.php');
    $migration->down();
    $migration->up();

    expect(Look::query()->sole()->only('casting_id', 'production_id'))
        ->toBe(['casting_id' => $castingId, 'production_id' => $this->production->id]);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'Later tables hold on to this one, and MySQL commits on every change of a table.');

test('a player says what is theirs is there, and nothing more', function () {
    $look = castAs('Annabel', $this->ruth);
    $this->actingAs($this->mila->user);
    $add = fn (array $item) => $this->post(route('productions.look-items.store', [$this->production, $look]), $item)->assertSessionHasNoErrors();
    $add(['name' => 'Spijkeroverall', 'acquire' => 'borrow', 'owner_member_id' => $this->mila->id, 'status' => 'fitted', 'cost_cents' => 1000]);
    $add(['name' => 'Wit T-shirt', 'acquire' => 'bring']);
    $add(['name' => 'Pruik', 'acquire' => 'buy', 'owner_member_id' => $this->ruth->id, 'due_date' => '2026-11-13', 'cost_cents' => 2495]);
    [$overall, $shirt, $wig] = $look->items;

    $items = collect($this->actingAs($this->ruth->user)->get(route('productions.looks.show', [$this->production, $look]))->assertOk()->inertiaProps('look.items'))->keyBy('name');

    expect($shirt->owner_member_id)->toBe($this->ruth->id)
        ->and($items['Pruik'])->toMatchArray(['is_late' => true, 'is_mine' => true, 'cost_cents' => 2495, 'can_edit' => false])
        ->and($items['Spijkeroverall'])->not->toHaveKey('cost_cents')
        ->and((new DepartmentProgress($this->production))->of(Department::Wardrobe))->toBe(['done' => 1, 'total' => 3]);

    $done = fn (LookItem $item, array $data = ['status' => 'ready']) => $this->put(route('productions.work.update', [$this->production, 'look_item', $item->id]), $data);
    $done($wig)->assertRedirect();
    $done($overall)->assertForbidden();
    $done($shirt, ['status' => 'programmed'])->assertSessionHasErrors('status');
    $this->patch(route('productions.look-items.update', [$this->production, $wig]), ['name' => 'Hoed'])->assertForbidden();
    $this->put(route('productions.work.update', [Production::factory()->create(), 'look_item', $wig->id]), ['status' => 'ready'])->assertNotFound();

    expect($wig->fresh()->status)->toBe(LookItemStatus::Ready)
        ->and($overall->fresh()->status)->toBe(LookItemStatus::Fitted);
});

test('moving work to a group keeps the status when it is already there', function () {
    $look = castAs('Annabel', $this->ruth);
    $item = $look->items()->create(['name' => 'Jurk', 'status' => LookItemStatus::Fitted]);
    $move = fn (string $group) => $this->put(route('productions.work.update', [$this->production, 'look_item', $item->id]), compact('group'))->assertRedirect();

    $move('done');
    expect($item->fresh()->status)->toBe(LookItemStatus::Fitted);
    $move('doing');
    expect($item->fresh()->status)->toBe(LookItemStatus::Found);
});

test('nobody but the player and the crew sees a look or its photos', function () {
    $look = castAs('Annabel', $this->ruth);
    $photo = addLookPhoto($look);
    $url = route('productions.looks.photos.show', [$this->production, $look, $photo]);

    $this->actingAs($this->ruth->user)->get($url)->assertOk()->assertHeader('Cache-Control', 'max-age=86400, private');
    $this->actingAs($this->jurre->user)->get($url)->assertForbidden();
    $this->get(route('productions.looks.show', [$this->production, $look]))->assertForbidden();
    $this->get(route('productions.looks.index', $this->production))->assertRedirect(route('productions.looks.mine', $this->production));
    expect($this->get(route('productions.looks.mine', $this->production))->inertiaProps('looks'))->toBe([]);
    $this->get(route('productions.print.show', [$this->production, 'lookbook', 'player' => $this->ruth->id]))->assertOk()->assertDontSee('Annabel');
    $this->post(route('productions.looks.photos.store', [$this->production, $look]), ['photo' => UploadedFile::fake()->image('x.jpg')])->assertForbidden();

    auth()->logout();
    $this->get($url)->assertRedirect(route('login'));
});

test('a player adds a photo to the own look and takes only that one away', function () {
    $look = castAs('Annabel', $this->ruth);
    $official = addLookPhoto($look);
    $this->actingAs($this->ruth->user)
        ->post(route('productions.looks.photos.store', [$this->production, $look]), ['photo' => UploadedFile::fake()->image('ik.jpg')])
        ->assertSessionHasNoErrors();
    $own = $look->photos()->whereKeyNot($official->id)->sole();

    $this->delete(route('productions.looks.photos.destroy', [$this->production, $look, $official]))->assertForbidden();
    $this->delete(route('productions.looks.photos.destroy', [$this->production, $look, $own]))->assertRedirect();

    expect($look->photos()->pluck('id')->all())->toBe([$official->id]);
    Storage::assertMissing($own->path);
});

test('a photo is gone from the disk with its casting', function (string $gone) {
    $look = castAs('Annabel', $this->ruth);
    $other = castAs('Vader', $this->jurre);
    $path = addLookPhoto($look)->path;
    $kept = addLookPhoto($other)->path;
    Storage::assertExists($path);
    $this->actingAs($this->director->user);

    match ($gone) {
        'place' => recast($look->casting->character, null),
        'member' => $this->delete(route('productions.members.destroy', [$this->production, $this->ruth]))->assertSessionHasNoErrors(),
        'character' => $this->delete(route('productions.characters.destroy', [$this->production, $look->casting->character]))->assertSessionHasNoErrors(),
    };

    expect(Look::query()->pluck('id')->all())->toBe([$other->id])->and(LookPhoto::query()->count())->toBe(1);
    Storage::assertMissing($path);
    Storage::assertExists($kept);
})->with(['place', 'member', 'character']);

test('whoever takes over a role takes over what its player arranged', function () {
    $look = castAs('Annabel', $this->ruth);
    $shirt = $look->items()->create(['name' => 'Wit T-shirt', 'acquire' => Acquire::Bring]);
    $overall = $look->items()->create(['name' => 'Overall', 'owner_member_id' => $this->mila->id]);

    recast($look->casting->character, $this->jurre);

    expect($shirt->fresh()->owner_member_id)->toBe($this->jurre->id)
        ->and($overall->fresh()->owner_member_id)->toBe($this->mila->id)
        ->and(Look::query()->count())->toBe(1);
});

test('the prints show what the looks say', function () {
    $look = castAs('Annabel', $this->ruth);
    speaks($this->scene8, 3, $look);
    addLookPhoto($look);
    $this->patch(route('productions.looks.update', [$this->production, $look]), ['description' => 'Spijkeroverall', 'makeup_note' => 'Lippenstift eraf', 'makeup_minutes' => 25])->assertSessionHasNoErrors();
    $look->items()->create(['name' => 'Witte sneakers', 'acquire' => Acquire::Bring]);

    foreach (['lookbook', 'wardrobe'] as $document) {
        $this->get(route('productions.print.show', [$this->production, $document]))->assertOk()
            ->assertSeeInOrder(['Annabel', 'Scène 8, deel 3'])
            ->assertSee(['data:image/jpeg;base64', 'Spijkeroverall', 'Lippenstift eraf', 'Witte sneakers', 'Ruth']);
    }
});
