<?php

use App\Enums\MemberRole;
use App\Enums\RecordingStatus;
use App\Jobs\MakeVoiceClips;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\TtsClip;
use App\Models\User;
use App\Support\AudioProcessor;
use App\Support\TtsGenerator;
use App\Support\UnusableAudio;
use App\Support\VoiceCast;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    Storage::fake('local');
    config(['voices.url' => 'http://voices.test']);
    Http::preventStrayRequests();
    Http::fake(['voices.test' => Http::response('wav')]);
    $this->mock(AudioProcessor::class)->shouldReceive('process')->andReturn(['audio' => 'sound', 'duration_ms' => 900])->byDefault();
    $this->production = Production::query()->sole();
    $this->scene = $this->production->scenes()->where('number', '1')->sole();
    $this->line = $this->scene->blocks()->where('type', 'dialogue')->whereNotNull('character_id')->firstOrFail();
    $this->player = User::query()->where('email', 'speler@example.com')->sole();
    $this->director = User::query()->where('email', 'regie@example.com')->sole();
    $this->actingAs($this->player);
});

function openScene()
{
    return test()->get(route('productions.practice.scene', [test()->production, test()->scene]))->assertOk();
}

function makeClips(): void
{
    (new MakeVoiceClips(test()->scene->id))->handle(app(TtsGenerator::class));
}

function clipOf(Block $block): ?TtsClip
{
    return TtsClip::query()->where('block_id', $block->id)->first();
}

function rewrite(Block $block, string $text): void
{
    $block->update(['content' => [['type' => 'text', 'text' => $text]], 'plain_text' => $text]);
}

test('the first who asks gets the missing clips made', function () {
    Queue::fake();
    expect(openScene()->inertiaProps('speech'))->toBe(['clips' => [], 'is_complete' => false]);
    Queue::assertPushedOn('voices', MakeVoiceClips::class, fn ($job) => $job->sceneId === $this->scene->id);

    makeClips();
    $speech = openScene()->inertiaProps('speech');
    expect($speech['is_complete'])->toBeTrue()
        ->and($speech['clips'][$this->line->uid]['id'])->toBe(clipOf($this->line)->id);

    $this->get(route('productions.practice.clip', [$this->production, clipOf($this->line)]))
        ->assertOk()->assertHeader('Content-Type', 'audio/mp4');
});

test('a changed line gets a new clip, and the others keep theirs', function () {
    makeClips();
    $before = TtsClip::query()->pluck('path', 'block_id');
    $asked = count(Http::recorded());

    rewrite($this->line, 'Dit zeg ik nu anders.');
    expect(openScene()->inertiaProps('speech.clips'))->toHaveKey($this->line->uid);

    $after = TtsClip::query()->pluck('path', 'block_id');
    expect(count(Http::recorded()))->toBe($asked + 1)
        ->and($after->except($this->line->id)->all())->toBe($before->except($this->line->id)->all())
        ->and($after[$this->line->id])->not->toBe($before[$this->line->id]);
    Storage::assertMissing($before[$this->line->id]);
    Storage::assertExists($after[$this->line->id]);
});

test('an old clip is not heard while the new one is made', function () {
    makeClips();
    Queue::fake();
    rewrite($this->line, 'Dit zeg ik nu anders.');

    expect(openScene()->inertiaProps('speech.clips'))->not->toHaveKey($this->line->uid);
});

test('a revision has every scene said', function () {
    Queue::fake();
    $this->actingAs($this->director)->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste']);

    Queue::assertPushed(MakeVoiceClips::class, $this->production->scenes()->count());
});

test('two characters in one scene sound different', function () {
    foreach (['Eva', 'Tom', 'Lars'] as $position => $name) {
        $character = Character::factory()->for($this->production)->create(['name' => $name, 'position' => 50 + $position]);
        Block::factory()->for($this->scene)->create(['type' => 'dialogue', 'character_id' => $character->id, 'position' => 900 + $position]);
    }

    $voices = VoiceCast::of($this->production);
    $here = $this->scene->blocks()->reorder()->whereNotNull('character_id')->distinct()->pluck('character_id');
    $heard = $here->map(fn (int $id) => $voices[$id]);
    expect($heard->unique())->toHaveCount($here->count())
        // And they keep it.
        ->and(VoiceCast::of($this->production))->toBe($voices);
});

test('directions have a voice of their own, and marks within a line are not said', function () {
    $direction = Block::factory()->for($this->scene)->create(['type' => 'direction', 'plain_text' => 'Het wordt donker.', 'position' => 900]);
    $free = Block::factory()->for($this->scene)->create(['type' => 'free', 'position' => 901]);
    $this->line->update(['content' => [
        ['type' => 'text', 'text' => 'Kom maar. '],
        ['type' => 'text', 'text' => 'Loopt weg.', 'marks' => [['type' => 'direction']]],
    ]]);
    makeClips();

    expect(clipOf($direction)->voice)->toBe('narrator')
        ->and(array_keys(VoiceCast::all()))->not->toContain('narrator')
        ->and(clipOf($free))->toBeNull();
    Http::assertSent(fn ($request) => $request['text'] === 'Kom maar.');
    Http::assertNotSent(fn ($request) => str_contains($request['text'], 'Loopt weg'));
});

test('a line without words is left alone', function () {
    rewrite($this->line, '...!');
    makeClips();

    expect(clipOf($this->line))->toBeNull()
        ->and(openScene()->inertiaProps('speech.is_complete'))->toBeTrue();
});

test('one line that fails does not stop the others', function () {
    $this->mock(AudioProcessor::class)->shouldReceive('process')
        ->andReturnUsing(fn () => count(Http::recorded()) === 1 ? throw new UnusableAudio('x') : ['audio' => 'sound', 'duration_ms' => 900]);
    makeClips();

    expect(TtsClip::query()->count())->toBe(count(Http::recorded()) - 1)->toBeGreaterThan(1);
});

test('a good recording goes before the voice of the server', function () {
    makeClips();
    $member = $this->line->character->castings()->firstOrFail()->productionMember;
    $recording = Recording::query()->create([
        'block_id' => $this->line->id, 'block_uid' => $this->line->uid, 'production_member_id' => $member->id,
        'status' => RecordingStatus::Ok, 'path' => 'x.m4a', 'duration_ms' => 1, 'text_hash' => 'x',
    ]);
    expect(openScene()->inertiaProps('speech.clips'))->not->toHaveKey($this->line->uid);

    $recording->update(['status' => RecordingStatus::Rejected]);
    expect(openScene()->inertiaProps('speech.clips'))->toHaveKey($this->line->uid);
});

test('without the server the browser speaks, and nothing complains', function () {
    makeClips();
    config(['voices.url' => null]);
    Queue::fake();

    expect(openScene()->inertiaProps('speech'))->toBe(['clips' => [], 'is_complete' => true]);
    $this->actingAs($this->director)->post(route('productions.revisions.store', $this->production), ['summary' => 'Eerste'])->assertSessionHasNoErrors();
    Queue::assertNotPushed(MakeVoiceClips::class);
    expect($this->get(route('productions.characters.index', $this->production))->inertiaProps('voices'))->toBe([]);
});

test('a server that does not answer lets the job try again, and the page works', function () {
    Queue::fake();
    Http::swap(new Factory);
    Http::fake(fn () => throw new ConnectionException('down'));

    openScene();
    expect(fn () => makeClips())->toThrow(ConnectionException::class);
    $this->actingAs($this->director)->get(route('productions.voices.sample', [$this->production, 'man']))->assertStatus(503);
});

test('the director chooses a voice, and the lines are said again', function () {
    makeClips();
    $character = $this->line->character;
    $choose = fn (?string $voice) => $this->put(route('productions.voices.update', [$this->production, $character]), ['voice' => $voice]);
    $choose('woman_low')->assertForbidden();

    $this->actingAs($this->director);
    $choose('narrator')->assertSessionHasErrors('voice');
    $choose('woman_low')->assertRedirect()->assertSessionHasNoErrors();
    expect(clipOf($this->line)->voice)->toBe('woman_low');

    $page = $this->get(route('productions.characters.index', $this->production));
    expect($page->inertiaProps('voices'))->toContain('man', 'woman_low')
        ->and(collect($page->inertiaProps('characters'))->firstWhere('id', $character->id)['voice'])->toBe('woman_low');

    // Automatic again: the voice that is heard least here.
    $choose(null);
    expect($character->fresh()->tts_voice)->not->toBeNull();
});

test('a sample is made once', function () {
    $sample = fn (string $voice) => $this->get(route('productions.voices.sample', [$this->production, $voice]));
    $sample('man')->assertForbidden();

    $this->actingAs($this->director);
    $sample('man')->assertOk();
    $sample('man')->assertOk();
    $sample('unknown')->assertNotFound();
    expect(Http::recorded())->toHaveCount(1);
});

test('only who practises here hears a clip', function () {
    makeClips();
    $clip = clipOf($this->line);

    $this->actingAs(User::query()->where('email', 'techniek@example.com')->sole())
        ->get(route('productions.practice.clip', [$this->production, $clip]))->assertForbidden();

    $other = Production::factory()->create();
    $member = ProductionMember::factory()->for($other)->role(MemberRole::Director)->create();
    $this->actingAs($member->user)->get(route('productions.practice.clip', [$other, $clip]))->assertNotFound();
});

test('the night clears files of lines that are gone', function () {
    makeClips();
    $path = clipOf($this->line)->path;
    $kept = TtsClip::query()->where('block_id', '!=', $this->line->id)->firstOrFail()->path;
    $this->line->delete();
    touch(Storage::path($path), now()->subDays(2)->getTimestamp());
    touch(Storage::path($kept), now()->subDays(2)->getTimestamp());
    $this->artisan('recordings:clean')->assertSuccessful();

    Storage::assertMissing($path);
    Storage::assertExists($kept);
});

test('a higher voice keeps its speed', function () {
    $folder = sys_get_temp_dir();
    Process::run(['ffmpeg', '-y', '-v', 'error', '-f', 'lavfi', '-i', 'sine=frequency=200:duration=3:sample_rate=22050', "{$folder}/tone.wav"])->throw();
    $processor = new AudioProcessor;
    $wav = (string) file_get_contents("{$folder}/tone.wav");

    expect($processor->process($wav, 'aresample=44100,asetrate=49392,aresample=44100,atempo=0.8929')['duration_ms'])
        ->toEqualWithDelta($processor->process($wav)['duration_ms'], 60);
})->skip(fn () => ! Process::run(['ffmpeg', '-version'])->successful(), 'ffmpeg is not installed');
