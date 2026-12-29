<?php

namespace App\Support;

use App\Enums\RecordingStatus;
use App\Models\Block;
use App\Models\Recording;
use App\Models\Scene;
use App\Models\TtsClip;
use Illuminate\Support\Collection;

/**
 * The one place that decides which voice a line has: the recording of whoever
 * plays the character in the generation of the line, as long as it is good.
 * Else the voice of the server, and without that the voice of the browser;
 * never the recording of another generation.
 */
readonly class VoiceResolver
{
    /** @var Collection<string, Recording> by line and player */
    private Collection $recordings;

    /** @var Collection<int, TtsClip> by paragraph */
    private Collection $clips;

    /** @var array<int, string> per character */
    private array $voices;

    public function __construct(private Scene $scene, private LineCast $cast)
    {
        $this->recordings = Recording::query()
            ->whereIn('block_id', Block::query()->where('scene_id', $scene->id)->select('id'))
            ->with('productionMember')
            ->get()
            ->toBase()
            ->keyBy(fn (Recording $recording) => "{$recording->block_id}-{$recording->production_member_id}");
        $this->voices = VoiceCast::of($scene->production);
        $this->clips = ! TtsGenerator::speaks($scene->production) ? collect() : TtsClip::query()
            ->whereIn('block_id', Block::query()->where('scene_id', $scene->id)->select('id'))
            ->get()
            ->toBase()
            ->keyBy('block_id');
    }

    public function of(Block $block): Voice
    {
        $casting = $this->cast->of($block, $this->scene);
        $recording = $casting === null ? null : $this->recordings->get("{$block->id}-{$casting->production_member_id}");

        return match ($recording?->status) {
            RecordingStatus::Ok => Voice::recording($recording),
            RecordingStatus::Stale => Voice::computer($this->clip($block), $recording->productionMember->display_name),
            default => Voice::computer($this->clip($block)),
        };
    }

    /** Only one that says the words of now, in the voice of now. */
    private function clip(Block $block): ?TtsClip
    {
        $clip = $this->clips->get($block->id);

        return Speech::of($block, $this->voices)?->fits($clip) ? $clip : null;
    }
}
