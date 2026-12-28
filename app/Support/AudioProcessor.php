<?php

namespace App\Support;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

/**
 * Makes one kind of file out of whatever a phone recorded or the server said: AAC, mono, without
 * silence around it and as loud as every other. The words stay as spoken.
 */
class AudioProcessor
{
    public const MAX_SECONDS = 60;

    /** How loud a voice should be, in LUFS. */
    public const LOUDNESS = -18;

    /** Below this there is only the noise of the room. */
    private const SILENT = -60;

    /** Only what browsers record, and only from the file itself: a file that points elsewhere is refused. */
    private const INPUT = ['-protocol_whitelist', 'file', '-format_whitelist', 'matroska,webm,mov,mp4,m4a,ogg,wav'];

    /** Longer is not one number. */
    private const MAX_MUSIC_SECONDS = 900;

    /** What a band has: also mp3, flac and aac. */
    private const MUSIC_INPUT = ['-protocol_whitelist', 'file', '-format_whitelist', 'mp3,flac,aac,mov,mp4,m4a,ogg,wav'];

    /**
     * A number as it was played: in stereo, only as loud as the voices.
     *
     * @return array{audio: string, duration_ms: int}
     *
     * @throws UnusableAudio
     */
    public function music(string $path): array
    {
        $target = str_replace('\\', '/', sys_get_temp_dir()).'/music-'.Str::uuid().'.m4a';

        try {
            $gain = self::LOUDNESS - $this->loudness($path, self::MAX_MUSIC_SECONDS + 1, self::MUSIC_INPUT);
            $this->ffmpeg([
                ...self::MUSIC_INPUT, '-t', self::MAX_MUSIC_SECONDS + 1, '-i', $path,
                '-map', '0:a:0', '-map_metadata', '-1', '-map_chapters', '-1',
                '-af', "volume={$gain}dB,alimiter=limit=0.84:level=false",
                '-ac', '2', '-ar', '44100', '-c:a', 'aac', '-b:a', '128k', '-movflags', '+faststart',
                '-f', 'ipod', $target,
            ]);
            $duration = $this->duration($target);

            if ($duration < 100 || $duration > self::MAX_MUSIC_SECONDS * 1000) {
                throw new UnusableAudio('Too short or too long for a number.');
            }

            return ['audio' => File::get($target), 'duration_ms' => $duration];
        } finally {
            File::delete($target);
        }
    }

    /**
     * @param  string|null  $filter  for ffmpeg, before anything else
     * @return array{audio: string, duration_ms: int}
     */
    public function process(string $raw, ?string $filter = null, int $seconds = self::MAX_SECONDS): array
    {
        $folder = str_replace('\\', '/', sys_get_temp_dir()).'/audio-'.Str::uuid();
        File::makeDirectory($folder, 0700, recursive: true);

        try {
            File::put("{$folder}/raw", $raw);
            $gain = self::LOUDNESS - $this->loudness("{$folder}/raw", $seconds);
            // Louder first, so that the same silence is cut from a soft voice.
            $trim = 'silenceremove=start_periods=1:start_threshold=-42dB:start_silence=0.15,areverse';
            $this->ffmpeg([
                ...self::INPUT, '-t', $seconds, '-i', "{$folder}/raw",
                '-map', '0:a:0', '-map_metadata', '-1',
                '-af', ($filter === null ? '' : "{$filter},")."highpass=f=80,volume={$gain}dB,{$trim},{$trim},alimiter=limit=0.84:level=false",
                '-ac', '1', '-ar', '44100', '-c:a', 'aac', '-b:a', '64k', '-movflags', '+faststart',
                '-f', 'ipod', "{$folder}/voice.m4a",
            ]);
            $duration = $this->duration("{$folder}/voice.m4a");

            if ($duration < 100) {
                throw new UnusableAudio('Nothing left after cutting the silence.');
            }

            return ['audio' => File::get("{$folder}/voice.m4a"), 'duration_ms' => $duration];
        } finally {
            File::deleteDirectory($folder);
        }
    }

    /**
     * @param  list<string>  $input  which files are allowed
     */
    public function loudness(string $path, int $seconds = self::MAX_SECONDS, array $input = self::INPUT): float
    {
        // A word can be shorter than what is needed to measure.
        $output = $this->ffmpeg([
            ...$input, '-t', $seconds, '-i', $path, '-map', '0:a:0',
            '-af', 'highpass=f=80,apad=pad_dur=1,loudnorm=print_format=json', '-f', 'null', '-',
        ])->errorOutput();
        $loudness = preg_match('/"input_i"\s*:\s*"(-?[\d.]+)"/', $output, $match) === 1 ? (float) $match[1] : -INF;

        if ($loudness < self::SILENT) {
            throw new UnusableAudio('There is nothing to be heard.');
        }

        return $loudness;
    }

    private function duration(string $path): int
    {
        $seconds = Process::timeout(30)
            ->run([config('services.ffmpeg.probe'), '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $path])
            ->throw()
            ->output();

        return (int) round((float) $seconds * 1000);
    }

    /**
     * @param  list<string|int>  $arguments
     */
    private function ffmpeg(array $arguments): ProcessResult
    {
        $result = Process::timeout(60)->run([config('services.ffmpeg.path'), '-hide_banner', '-nostdin', '-y', ...array_map(strval(...), $arguments)]);

        if ($result->failed()) {
            // Without the program it is not the fault of the file.
            $this->isInstalled() ? throw new UnusableAudio(Str::limit($result->errorOutput(), 1000)) : $result->throw();
        }

        return $result;
    }

    private function isInstalled(): bool
    {
        return Process::timeout(10)->run([config('services.ffmpeg.path'), '-version'])->successful();
    }
}
