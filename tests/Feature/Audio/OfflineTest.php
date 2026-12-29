<?php

use App\Enums\RecordingStatus;
use App\Models\Block;
use App\Models\Casting;
use App\Models\PracticeStat;
use App\Models\Production;
use App\Models\Recording;
use App\Models\User;
use App\Support\ShellFiles;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->actingAs($this->player);
});

/** A recording by whoever says the first line of this character. */
function takenAlong(string $character = 'Antoon', ?string $generation = null): Recording
{
    $block = Block::query()->whereRelation('scene', 'number', '1')->whereRelation('character', 'name', $character)->orderBy('position')->firstOrFail();
    $member = Casting::query()->whereRelation('character', 'name', $character)
        ->when($generation, fn ($castings) => $castings->whereRelation('generation', 'letter', $generation))
        ->firstOrFail()->production_member_id;
    $path = "productions/1/recordings/{$block->id}-{$member}.m4a";
    Storage::put($path, 'sound');

    return Recording::query()->create([
        'block_id' => $block->id, 'block_uid' => $block->uid, 'production_member_id' => $member,
        'status' => RecordingStatus::Ok, 'path' => $path, 'duration_ms' => 1200, 'text_hash' => 'x',
    ]);
}

function bundle(): array
{
    return test()->getJson(route('productions.practice.bundle', [test()->production, test()->scene]))->assertOk()->json();
}

function listed(): array
{
    $scenes = test()->get(route('productions.practice.offline', test()->production))->assertOk()->inertiaProps('scenes');

    return collect($scenes)->firstWhere('id', test()->scene->id);
}

function practised(array $data)
{
    return test()->postJson(route('productions.practice.finish', [test()->production, test()->scene]), $data);
}

test('the bundle has the same as the page, and files that this player may hear', function () {
    $recording = takenAlong();
    // Of the other generation: never heard, so it does not come along.
    takenAlong('Maria', 'B');
    $bundle = bundle();
    $page = $this->get(route('productions.practice.scene', [$this->production, $this->scene]));

    foreach (['cards', 'roles', 'revision', 'scene', 'memberId', 'settings'] as $prop) {
        expect($bundle['props'][$prop])->toEqual($page->inertiaProps($prop));
    }

    expect($bundle['files'])->toHaveCount(1)
        ->and($bundle['files'][0]['url'])->toStartWith("/productions/{$this->production->slug}/recordings/{$recording->id}/audio?v=")
        ->and($bundle['voices'])->toBe(1);
    $this->get($bundle['files'][0]['url'])->assertOk();
});

test('the music comes along when it plays', function () {
    $item = $this->production->runningOrder()->where('item_type', 'music_item')->firstOrFail()->item;
    Storage::put('music.m4a', 'sound');
    $item->forceFill(['recording_path' => 'music.m4a', 'recording_duration_ms' => 1000])->save();
    $bundles = fn () => collect($this->get(route('productions.practice.offline', $this->production))->inertiaProps('scenes'))->where('has_music', true)->count();
    $this->actingAs($this->director);

    expect($bundles())->toBe(1);
    $item->forceFill(['play_in_practice' => false])->save();
    expect($bundles())->toBe(0);
});

test('the version changes with a revision, a recording and the text, and else stays', function () {
    $versions = [listed()['version']];
    expect(listed()['version'])->toBe($versions[0])->and(bundle()['version'])->toBe($versions[0]);

    $recording = takenAlong();
    $versions[] = listed()['version'];
    $recording->update(['status' => RecordingStatus::Rejected]);
    expect(listed()['version'])->toBe($versions[0]);

    $this->actingAs($this->director)->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste']);
    $this->actingAs($this->player);
    $versions[] = listed()['version'];

    $this->scene->blocks()->where('type', 'dialogue')->firstOrFail()->update(['plain_text' => 'Anders', 'content' => [['type' => 'text', 'text' => 'Anders']]]);
    $versions[] = listed()['version'];

    expect(array_unique($versions))->toHaveCount(4);
});

test('someone who does not practise gets nothing', function () {
    $this->actingAs(User::query()->where('email', 'techniek@example.com')->sole());
    $this->get(route('productions.practice.offline', $this->production))->assertForbidden();
    $this->getJson(route('productions.practice.bundle', [$this->production, $this->scene]))->assertForbidden();

    $this->actingAs(User::factory()->create())->getJson(route('productions.practice.bundle', [$this->production, $this->scene]))->assertNotFound();

    $other = Production::factory()->hasScenes(1)->create()->scenes()->sole();
    $this->actingAs($this->player)->getJson(route('productions.practice.bundle', [$this->production, $other]))->assertNotFound();

    auth()->logout();
    $this->getJson(route('productions.practice.bundle', [$this->production, $this->scene]))->assertUnauthorized();
});

test('what was counted without a connection is added later', function () {
    Carbon::setTestNow('2026-12-10 12:00');
    practised(['times' => 3, 'on' => '2026-12-08', 'revision' => 0])->assertJsonPath('count', 3);
    expect(PracticeStat::query()->sole()->last_practiced_on)->toBe('2026-12-08');

    practised([])->assertJsonPath('count', 4);
    // An older day does not go before a newer one, and a day to come is today.
    practised(['times' => 1, 'on' => '2026-12-09', 'revision' => 0])->assertJsonPath('count', 5);
    practised(['times' => 1, 'on' => '2027-01-01', 'revision' => 0])->assertJsonPath('count', 6);
    expect(PracticeStat::query()->sole()->last_practiced_on)->toBe('2026-12-10');

    practised(['times' => 0])->assertUnprocessable();
    practised(['on' => 'gisteren'])->assertUnprocessable();
});

test('practising an older revision does not count for the new one', function () {
    $this->actingAs($this->director)->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste']);
    $this->actingAs($this->player);

    practised(['times' => 2, 'on' => '2026-12-08', 'revision' => 0])->assertOk()->assertJsonPath('count', 0);
    expect(PracticeStat::query()->count())->toBe(0);
});

test('settings can be sent later', function () {
    $settings = ['read_directions' => true, 'play_music' => false, 'auto_advance' => true, 'tempo' => 1.2];
    $this->putJson(route('productions.practice.settings', $this->production), $settings)->assertOk()->assertJson($settings);
});

test('the files of the tool exist, with the page of a scene and its fonts', function () {
    $files = ShellFiles::all();
    expect($files)->not->toBeEmpty()
        ->and(implode(' ', $files))->toContain('/build/assets/scene-', '/build/assets/offline-', '/build/assets/nl-', '.css', '.woff2');

    foreach ($files as $file) {
        expect(is_file(public_path($file)))->toBeTrue();
    }
});
