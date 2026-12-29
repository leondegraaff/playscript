<?php

namespace App\Support;

use App\Models\Block;
use App\Models\Production;
use App\Models\Scene;
use App\Models\TtsClip;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The voice of the server: asks the container to say a paragraph and keeps
 * the sound.
 */
readonly class TtsGenerator
{
    /** Longer than anyone speaks without a pause. */
    private const MAX_SECONDS = 600;

    public function __construct(private AudioProcessor $processor) {}

    public static function isOn(): bool
    {
        return filled(config('voices.url'));
    }

    /** Only a script in a language that it has a model of. */
    public static function speaks(Production $production): bool
    {
        return self::isOn() && in_array($production->language->value, config('voices.languages'), true);
    }

    /**
     * What still has to be said in this scene, or was changed since.
     *
     * @return list<Speech>
     */
    public function missing(Scene $scene): array
    {
        $voices = VoiceCast::of($scene->production);

        if (! self::speaks($scene->production)) {
            return [];
        }

        $blocks = $scene->blocks()->get();
        $clips = TtsClip::query()->whereIn('block_id', $blocks->modelKeys())->get()->groupBy('block_id');

        return array_values($blocks->toBase()
            ->map(fn (Block $block) => Speech::of($block, $voices))
            ->filter(fn (?Speech $speech) => $speech !== null
                && ! $clips->get($speech->block->id, collect())->contains(fn (TtsClip $clip) => $speech->fits($clip)))
            ->all());
    }

    /**
     * Takes the place of every other clip of the paragraph.
     *
     * @throws UnusableAudio when nothing can be heard
     */
    public function make(Speech $speech): void
    {
        $sound = $this->say($speech->text, $speech->voice);
        $path = "productions/{$speech->block->scene->production_id}/voices/".Str::random(40).'.m4a';
        Storage::put($path, $sound['audio']);

        DB::transaction(function () use ($speech, $path, $sound): void {
            // The line may be gone by now, or another job may be at it too.
            if (Block::query()->whereKey($speech->block->id)->lockForUpdate()->first() === null) {
                Storage::delete($path);

                return;
            }

            TtsClip::query()->where('block_id', $speech->block->id)->get()->each->delete();
            TtsClip::query()->create([
                'block_id' => $speech->block->id,
                'voice' => $speech->voice,
                'kind' => $speech->kind,
                'text_hash' => $speech->hash,
                'path' => $path,
                'duration_ms' => $sound['duration_ms'],
            ]);
        });
    }

    /**
     * How a voice sounds, to choose by. Made once.
     */
    public function sample(Production $production, string $voice): string
    {
        $text = (string) __('messages.voice_sample', [], $production->language->value);
        $path = 'voices/'.md5((string) json_encode([$text, Speech::sound($voice)])).'.m4a';

        if (! Storage::exists($path)) {
            Storage::put($path, $this->say($text, $voice)['audio']);
        }

        return $path;
    }

    /**
     * @return array{audio: string, duration_ms: int}
     */
    private function say(string $text, string $voice): array
    {
        ['model' => $model, 'pitch' => $pitch, 'length' => $length] = Speech::sound($voice);
        $wav = Http::connectTimeout(3)->timeout(60)
            ->post(config('voices.url'), ['model' => $model, 'text' => $text, 'length' => $length])
            ->throw()
            ->body();

        // Played faster it sounds higher; after that back to its own speed.
        $filter = $pitch === 1.0 ? null : 'aresample=44100,asetrate='.(int) round(44100 * $pitch).',aresample=44100,atempo='.round(1 / $pitch, 4);

        return $this->processor->process($wav, $filter, self::MAX_SECONDS);
    }
}
