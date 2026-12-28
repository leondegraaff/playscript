<?php

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Jobs\ProcessMusic;
use App\Models\Annotation;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use App\Support\AudioProcessor;
use App\Support\MusicPlace;
use App\Support\MusicPlaces;
use App\Support\RunningOrder;
use App\Support\UnusableAudio;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    Queue::fake();
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->item = numberAfter('1', 'Avond');
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->band = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Band)->create();
    $this->actingAs($this->band->user);
});

function numberAfter(string $scene, string $title): MusicItem
{
    $production = test()->production;
    $row = $production->runningOrder()->where('item_type', 'scene')
        ->where('item_id', $production->scenes()->where('number', $scene)->value('id'))->sole();
    $item = $production->musicItems()->create(['title' => $title]);
    RunningOrder::insert($production, $item, $row->id);

    return $item;
}

function musicUrl(string $action, ?MusicItem $item = null): string
{
    return route("productions.music.recording.{$action}", [test()->production, $item ?? test()->item]);
}

function musicFile(string $content = "ID3\x03\x00\x00\x00\x00\x00\x00\xFF\xFB\x90\x00"): UploadedFile
{
    $path = (string) tempnam(sys_get_temp_dir(), 'music');
    file_put_contents($path, $content);

    return new UploadedFile($path, 'avond.mp3', test: true);
}

function withMusic(MusicItem $item, string $name = 'old'): MusicItem
{
    $path = "productions/{$item->production_id}/music/{$name}.m4a";
    Storage::put($path, 'sound');
    $item->forceFill(['recording_path' => $path, 'recording_duration_ms' => 168000])->save();

    return $item;
}

function processMusic(): void
{
    (new ProcessMusic(test()->item->id, (string) test()->item->fresh()->recording_raw_path, test()->band->id))->handle(app(AudioProcessor::class));
}

/** @return list<string> the cards of scene 1, music by its title */
function practiceCards(): array
{
    $cards = test()->actingAs(test()->player)->get(route('productions.practice.scene', [test()->production, test()->scene]))->assertOk()->inertiaProps('cards');

    return array_map(fn (array $card) => $card['music']['title'] ?? $card['type'], $cards);
}

test('the band adds a recording, and replaces it', function () {
    withMusic($this->item);
    $this->post(musicUrl('store'), ['audio' => musicFile()])->assertSessionHasNoErrors()->assertRedirect();
    $raw = $this->item->fresh()->recording_raw_path;
    Queue::assertPushed(ProcessMusic::class, fn ($job) => $job->rawPath === $raw);
    // Until the new one is ready the old one sounds.
    $this->get(musicUrl('show'))->assertOk();

    $this->mock(AudioProcessor::class)->shouldReceive('music')->andReturn(['audio' => 'new sound', 'duration_ms' => 215000]);
    processMusic();

    $item = $this->item->fresh();
    expect($item->only('recording_raw_path', 'recording_duration_ms', 'recording_uploaded_by'))->toBe([
        'recording_raw_path' => null, 'recording_duration_ms' => 215000, 'recording_uploaded_by' => $this->band->id,
    ]);
    Storage::assertMissing([$raw, "productions/{$this->production->id}/music/old.m4a"]);
    expect(Storage::get($item->recording_path))->toBe('new sound');
    $this->get(route('productions.audio.music', $this->production))->assertInertia(fn ($page) => $page
        ->component('productions/audio/music')
        ->where('items', fn ($items) => collect($items)->firstWhere('id', $item->id)['recording']['by'] === $this->band->display_name));
});

test('a file that cannot be used leaves the old recording', function () {
    withMusic($this->item);
    $this->post(musicUrl('store'), ['audio' => musicFile()]);
    $this->mock(AudioProcessor::class)->shouldReceive('music')->andThrow(new UnusableAudio('silent'));
    processMusic();

    expect($this->item->fresh()->only('recording_raw_path', 'recording_failed'))->toBe(['recording_raw_path' => null, 'recording_failed' => true]);
    $this->get(musicUrl('show'))->assertOk();
});

test('a job for a file that was replaced does nothing', function () {
    $this->post(musicUrl('store'), ['audio' => musicFile()]);
    $first = $this->item->fresh()->recording_raw_path;
    $this->post(musicUrl('store'), ['audio' => musicFile()]);
    $this->mock(AudioProcessor::class)->shouldNotReceive('music');
    (new ProcessMusic($this->item->id, $first, $this->band->id))->handle(app(AudioProcessor::class));

    Storage::assertMissing($first);
    Storage::assertExists($this->item->fresh()->recording_raw_path);
});

test('only sound is accepted', function () {
    $this->post(musicUrl('store'), ['audio' => musicFile('<html><script>alert(1)</script></html>')])->assertSessionHasErrors('audio');
});

test('only the director and the band manage the music', function () {
    withMusic($this->item);
    $tech = ProductionMember::factory()->for($this->production)->role(MemberRole::Department, Department::Tech)->create()->user;
    $page = route('productions.audio.music', $this->production);

    foreach ([$this->player, $tech] as $user) {
        $this->actingAs($user);
        $this->get($page)->assertForbidden();
        $this->post(musicUrl('store'), ['audio' => musicFile()])->assertForbidden();
        $this->put(musicUrl('update'), ['plays' => false])->assertForbidden();
        $this->delete(musicUrl('destroy'))->assertForbidden();
    }

    // Who practises hears it, others do not.
    $this->get(musicUrl('show'))->assertForbidden();
    $this->actingAs($this->player)->get(musicUrl('show'))->assertOk();
    $this->actingAs(User::factory()->create())->get(musicUrl('show'))->assertNotFound();
    $this->actingAs($this->director)->get($page)->assertOk();

    // The band has the music and nothing else of the page.
    $this->actingAs($this->band->user)->get($page)->assertOk();
    $this->get(route('productions.audio.index', $this->production))->assertForbidden();

    // Not by way of another production either.
    $other = Production::factory()->create();
    ProductionMember::factory()->for($other)->role(MemberRole::Director)->create(['user_id' => $this->director->id]);
    $this->actingAs($this->director)->get(route('productions.music.recording.show', [$other, $this->item]))->assertNotFound();
});

test('a number plays where it is in the running order', function () {
    $before = practiceCards();
    expect($before)->not->toContain('Avond');

    withMusic($this->item);
    expect(practiceCards())->toBe([...$before, 'Avond']);

    $this->actingAs($this->band->user)->put(musicUrl('update'), ['plays' => false])->assertRedirect();
    expect(practiceCards())->toBe($before);
});

test('a number that is marked in the text plays there', function () {
    withMusic($this->item);
    $blocks = $this->scene->blocks()->where('plain_text', '!=', '')->get();
    Annotation::query()->create(['block_id' => $blocks[1]->id, 'mark_id' => (string) Str::uuid(), 'type' => 'music', 'text' => 'Avond', 'subject_type' => 'music_item', 'subject_id' => $this->item->id]);

    expect(array_search('Avond', practiceCards(), true))->toBe(2)
        ->and(array_count_values(practiceCards())['Avond'])->toBe(1);
});

test('the place of a number', function () {
    $opening = $this->production->musicItems()->create(['title' => 'Opening']);
    RunningOrder::insert($this->production, $opening, null);
    $this->production->runningOrder()->where('item_type', 'music_item')->where('item_id', $opening->id)->update(['position' => -1]);
    $places = collect(MusicPlaces::of($this->production))->mapWithKeys(fn (MusicPlace $place) => [$place->item->title => "{$place->at} {$place->scene?->number}"]);

    expect($places['Opening'])->toBe('before 1')->and($places['Avond'])->toBe('after 1');
});

test('the recording goes with the number, and by itself', function () {
    $path = withMusic($this->item)->recording_path;
    $this->delete(musicUrl('destroy'))->assertRedirect();
    Storage::assertMissing($path);
    expect($this->item->fresh()->recording_path)->toBeNull();

    withMusic($this->item->fresh());
    $this->actingAs($this->director)->delete(route('productions.music.destroy', [$this->production, $this->item]))->assertRedirect();
    Storage::assertMissing($path);
});

test('at night only the loose files are cleared', function () {
    $kept = withMusic($this->item)->recording_path;
    $loose = "productions/{$this->production->id}/music/loose.mp3";
    Storage::put($loose, 'x');
    touch(Storage::path($kept), now()->subDays(2)->getTimestamp());
    touch(Storage::path($loose), now()->subDays(2)->getTimestamp());
    $this->artisan('recordings:clean')->assertSuccessful();

    Storage::assertExists($kept);
    Storage::assertMissing($loose);
});

test('an mp3 becomes a file that every phone plays, in stereo', function () {
    $path = str_replace('\\', '/', sys_get_temp_dir()).'/song-'.uniqid().'.mp3';
    Process::run(['ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', 'aevalsrc=0.05*sin(2*PI*220*t)|0.05*sin(2*PI*330*t):d=3', $path])->throw();

    try {
        $result = app(AudioProcessor::class)->music($path);
        file_put_contents($path, $result['audio']);
        $stream = Process::run(['ffprobe', '-v', 'error', '-show_entries', 'stream=codec_name,channels', '-of', 'csv=p=0', $path])->output();
        expect(trim($stream))->toBe('aac,2')
            ->and($result['duration_ms'])->toBeBetween(2900, 3200)
            ->and(app(AudioProcessor::class)->loudness($path))->toBeBetween(-20.0, -16.0);
        file_put_contents($path, "#EXTM3U\nhttp://example.com/x.mp3");
        expect(fn () => app(AudioProcessor::class)->music($path))->toThrow(UnusableAudio::class);
    } finally {
        unlink($path);
    }
})->skip(fn () => ! (bool) rescue(fn () => Process::run(['ffmpeg', '-version'])->successful(), false, false), 'needs ffmpeg');
