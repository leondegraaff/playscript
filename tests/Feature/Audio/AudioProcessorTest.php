<?php

use App\Enums\RecordingStatus;
use App\Jobs\ProcessRecording;
use App\Models\Block;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Support\AudioProcessor;
use App\Support\CueExtractor;
use App\Support\UnusableAudio;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/**
 * Sound as a phone sends it: an iPhone records mp4, Android webm. Without
 * silence it lasts two seconds.
 */
function phone(string $kind, float $decibel = 0, float $silence = 1): string
{
    $path = sys_get_temp_dir().'/phone-'.uniqid().($kind === 'iphone' ? '.mp4' : '.webm');
    $codec = $kind === 'iphone'
        ? ['-c:a', 'aac', '-ar', '48000', '-movflags', 'frag_keyframe+empty_moov']
        : ['-c:a', 'libopus', '-ar', '48000'];
    // Swells like syllables do.
    $voice = 'aevalsrc=0.3*sin(2*PI*220*t)*(0.6+0.4*sin(2*PI*4*t)):d=2:s=48000';

    try {
        Process::run([
            'ffmpeg', '-v', 'error', '-f', 'lavfi', '-i', $voice,
            '-af', 'volume='.$decibel.'dB,adelay='.(int) ($silence * 1000).',apad=pad_dur='.$silence, ...$codec, $path,
        ])->throw();

        return File::get($path);
    } finally {
        File::delete($path);
    }
}

function loudnessOf(string $audio): float
{
    $path = str_replace('\\', '/', sys_get_temp_dir()).'/loudness-'.uniqid().'.m4a';
    File::put($path, $audio);

    try {
        return app(AudioProcessor::class)->loudness($path);
    } finally {
        File::delete($path);
    }
}

function hasFfmpeg(): bool
{
    try {
        return Process::run(['ffmpeg', '-version'])->successful();
    } catch (Throwable) {
        return false;
    }
}

test('every phone gives the same kind of file, as loud and without silence', function () {
    $results = array_map(app(AudioProcessor::class)->process(...), [
        phone('iphone', -30),
        phone('android', 0),
        phone('android', -20, 0.1),
    ]);

    foreach ($results as $result) {
        expect(substr($result['audio'], 4, 7))->toBe('ftypM4A')
            ->and($result['duration_ms'])->toBeGreaterThan(1900)->toBeLessThan(2700)
            ->and(loudnessOf($result['audio']))->toEqualWithDelta(AudioProcessor::LOUDNESS, 1.0);
    }
})->skip(fn () => ! hasFfmpeg(), 'needs ffmpeg');

test('what is no voice is refused', function (string $kind) {
    $raw = match ($kind) {
        'silence' => phone('android', -90),
        'nonsense' => str_repeat('no sound', 100),
        // A list that points to other files.
        'playlist' => "#EXTM3U\n#EXT-X-TARGETDURATION:1\n#EXTINF:1,\nfile:///etc/passwd\n#EXT-X-ENDLIST\n",
    };

    expect(fn () => app(AudioProcessor::class)->process($raw))->toThrow(UnusableAudio::class);
})->with(['silence', 'nonsense', 'playlist'])->skip(fn () => ! hasFfmpeg(), 'needs ffmpeg');

function waiting(string $raw): Recording
{
    Storage::fake('local');
    Storage::put('productions/1/recordings/raw', $raw);
    $member = ProductionMember::factory()->create();
    $block = Block::factory()->create();

    return Recording::query()->create([
        'block_id' => $block->id, 'block_uid' => $block->uid, 'production_member_id' => $member->id,
        'status' => RecordingStatus::Processing, 'raw_path' => 'productions/1/recordings/raw', 'text_hash' => 'x',
    ]);
}

test('processing leaves only the new file', function () {
    $recording = waiting(phone('iphone'));
    ProcessRecording::dispatchSync($recording->id, $recording->raw_path);
    $recording->refresh();

    expect($recording->status)->toBe(RecordingStatus::Ok)
        ->and($recording->duration_ms)->toBeGreaterThan(1900)
        ->and(Storage::allFiles())->toBe([$recording->path]);
})->skip(fn () => ! hasFfmpeg(), 'needs ffmpeg');

test('a recording without a voice has failed', function () {
    $recording = waiting('no sound');
    ProcessRecording::dispatchSync($recording->id, $recording->raw_path);

    expect($recording->fresh()->status)->toBe(RecordingStatus::Failed)
        ->and(Storage::allFiles())->toBe([]);
})->skip(fn () => ! hasFfmpeg(), 'needs ffmpeg');

test('a file that was replaced or deleted while it waited is not kept', function () {
    $recording = waiting('sound');
    $recording->update(['raw_path' => 'productions/1/recordings/newer']);
    ProcessRecording::dispatchSync($recording->id, 'productions/1/recordings/raw');

    expect($recording->fresh()->status)->toBe(RecordingStatus::Processing)
        ->and(Storage::allFiles())->toBe([]);
});

test('the cue is the last sentence, twelve words at most', function (string $text, string $cue) {
    expect(CueExtractor::of($text))->toBe($cue);
})->with([
    ['Kom je?', 'Kom je?'],
    ['Nee! Daar zit  niks in.', '… Daar zit niks in.'],
    ['een twee drie vier vijf zes zeven acht negen tien elf twaalf dertien', '… twee drie vier vijf zes zeven acht negen tien elf twaalf dertien'],
    ['Tja…., wie zal het zeggen.', 'Tja…., wie zal het zeggen.'],
    ['', ''],
]);
