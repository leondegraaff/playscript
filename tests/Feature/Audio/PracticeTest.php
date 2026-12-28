<?php

use App\Enums\MemberRole;
use App\Enums\RecordingStatus;
use App\Models\Block;
use App\Models\Casting;
use App\Models\PracticeSetting;
use App\Models\PracticeStat;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->member = $this->production->memberFor($this->player);
    $this->actingAs($this->player);
});

function spokenLine(string $character, string $scene = '1'): Block
{
    return Block::query()
        ->whereRelation('scene', 'number', $scene)
        ->whereRelation('character', 'name', $character)
        ->orderBy('position')
        ->firstOrFail();
}

/** A line of Maria in the scene with both generations. */
function bothSay(): Block
{
    return Block::factory()->create([
        'scene_id' => test()->production->scenes()->where('number', '3')->value('id'),
        'type' => 'dialogue',
        'character_id' => spokenLine('Maria')->character_id,
    ]);
}

function castPlayer(string $character, ?string $generation = null): ProductionMember
{
    return Casting::query()
        ->whereRelation('character', 'name', $character)
        ->when($generation, fn ($castings) => $castings->whereRelation('generation', 'letter', $generation))
        ->firstOrFail()->productionMember;
}

function clip(Block $block, ProductionMember $member, RecordingStatus $status = RecordingStatus::Ok): Recording
{
    $path = "productions/{$member->production_id}/recordings/{$block->id}-{$member->id}.m4a";
    Storage::put($path, 'sound');

    return Recording::query()->create([
        'block_id' => $block->id, 'block_uid' => $block->uid, 'production_member_id' => $member->id,
        'status' => $status, 'path' => $path, 'duration_ms' => 1200, 'text_hash' => 'x',
    ]);
}

/** What the card of this line says. */
function heard(Block $block): array
{
    $cards = test()->get(route('productions.practice.scene', [test()->production, $block->scene_id]))
        ->assertOk()->inertiaProps('cards');

    return collect($cards)->firstWhere('uid', $block->uid)['line'];
}

function finishScene()
{
    return test()->postJson(route('productions.practice.finish', [test()->production, test()->scene]));
}

test('a line sounds as the player of the generation of the scene, else as the computer', function () {
    $line = spokenLine('Antoon');
    $player = castPlayer('Antoon');
    $clip = clip($line, $player);

    expect(heard($line)['recording'])->toMatchArray(['id' => $clip->id, 'by' => $player->display_name])
        ->and(heard($line)['is_mine'])->toBeFalse();

    $clip->delete();
    expect(heard($line)['recording'])->toBeNull();
});

test('a recording of the other generation is never used', function () {
    $line = spokenLine('Maria');
    clip($line, castPlayer('Maria', 'B'));

    expect(heard($line)['recording'])->toBeNull();

    $own = clip($line, $this->member);
    expect(heard($line)['recording']['id'])->toBe($own->id);
});

test('only a good recording sounds, and the card says who has to record again', function (RecordingStatus $status, bool $isAwaited) {
    $line = spokenLine('Antoon');
    $player = castPlayer('Antoon');
    clip($line, $player, $status);

    expect(heard($line)['recording'])->toBeNull()
        ->and(heard($line)['awaited'])->toBe($isAwaited ? $player->display_name : null);
})->with([
    'stale' => [RecordingStatus::Stale, true],
    'rejected' => [RecordingStatus::Rejected, false],
    'processing' => [RecordingStatus::Processing, false],
]);

test('a part without a generation sounds as its only player', function () {
    $line = spokenLine('Antoon');
    Casting::query()->where('character_id', $line->character_id)->delete();
    $player = ProductionMember::factory()->for($this->production)->role(MemberRole::Actor)->create();
    Casting::query()->create(['character_id' => $line->character_id, 'generation_id' => null, 'production_member_id' => $player->id]);
    $clip = clip($line, $player);

    expect(heard($line)['recording']['id'])->toBe($clip->id);
});

test('with two generations on stage the generation of the line decides', function () {
    $line = bothSay();
    $other = clip($line, castPlayer('Maria', 'B'));

    // Open: the computer says it, and both can practise it as their own.
    expect(heard($line))->toMatchArray(['recording' => null, 'is_mine' => true]);

    $line->update(['generation_id' => $this->production->generations()->where('letter', 'B')->value('id')]);
    expect(heard($line)['recording']['id'])->toBe($other->id)
        ->and(heard($line)['is_mine'])->toBeFalse();
});

test('a scene counts once per time to the end, and only the day is kept', function () {
    Carbon::setTestNow('2026-12-06 20:15');
    $this->get(route('productions.practice.scene', [$this->production, $this->scene]));
    expect(PracticeStat::query()->count())->toBe(0);

    finishScene()->assertOk()->assertJsonPath('count', 1);
    Carbon::setTestNow('2026-12-08 09:30');
    finishScene()->assertJsonPath('count', 2);

    expect(PracticeStat::query()->sole()->last_practiced_on)->toBe('2026-12-08')
        ->and(Schema::getColumnListing('practice_stats'))->toEqualCanonicalizing([
            'id', 'production_member_id', 'scene_id', 'count', 'last_practiced_on', 'since_revision',
        ]);

    $mine = collect($this->get(route('productions.practice.index', $this->production))->inertiaProps('scenes'))
        ->firstWhere('id', $this->scene->id);
    expect($mine)->toMatchArray(['count' => 2, 'last_on' => '2026-12-08']);
});

test('after a revision the count starts again', function () {
    finishScene();
    $this->actingAs($this->director)->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste']);
    $this->actingAs($this->player);

    $page = $this->get(route('productions.practice.index', $this->production));
    expect(collect($page->inertiaProps('scenes'))->sum('count'))->toBe(0)
        ->and($page->inertiaProps('revision'))->toBe(1);

    finishScene()->assertJsonPath('count', 1);
    expect(PracticeStat::query()->sole()->since_revision)->toBe(1);
});

test('a player gets the scenes of the own generation, a director all of them', function () {
    bothSay();
    $numbers = fn () => collect($this->get(route('productions.practice.index', $this->production))->inertiaProps('scenes'))->pluck('number');

    expect($numbers())->toContain('1', '3')->not->toContain('2');

    $this->actingAs($this->director);
    expect($numbers())->toHaveCount($this->production->scenes()->count());
});

test('someone without a part does not practise', function () {
    $this->actingAs(User::query()->where('email', 'techniek@example.com')->sole());

    $this->get(route('productions.practice.index', $this->production))->assertForbidden();
    $this->get(route('productions.practice.scene', [$this->production, $this->scene]))->assertForbidden();
    finishScene()->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->get(route('productions.practice.index', $this->production))->assertNotFound();
});

test('a scene of another production is not found here', function () {
    $other = Production::factory()->hasScenes(1)->create()->scenes()->sole();

    $this->get(route('productions.practice.scene', [$this->production, $other]))->assertNotFound();
});

test('settings are kept per person', function () {
    $settings = ['read_directions' => true, 'play_music' => false, 'auto_advance' => true, 'tempo' => 0.8];
    $save = fn (array $data) => $this->put(route('productions.practice.settings', $this->production), $data);
    $save($settings)->assertRedirect()->assertSessionHasNoErrors();
    $save([...$settings, 'tempo' => 1.2])->assertRedirect()->assertSessionHasNoErrors();
    $save([...$settings, 'tempo' => 3])->assertSessionHasErrors('tempo');

    expect(PracticeSetting::query()->sole()->tempo)->toBe(1.2);
    $of = fn () => $this->get(route('productions.practice.scene', [$this->production, $this->scene]))->inertiaProps('settings');
    expect($of())->toMatchArray(['read_directions' => true, 'play_music' => false, 'auto_advance' => true]);

    $this->actingAs($this->director);
    expect($of())->toMatchArray(['read_directions' => false, 'play_music' => true, 'auto_advance' => false]);
});
