<?php

namespace App\Support;

use App\Enums\RecordingGroup;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Recording;

/**
 * A line of a player, with the recording if there is one.
 */
readonly class RecordingLine
{
    public string $text;

    public RecordingGroup $group;

    /**
     * @param  array{speaker: string, text: string}|null  $cue  the words before it
     */
    public function __construct(
        public Block $block,
        public Casting $casting,
        public ?Recording $recording,
        public ?array $cue,
    ) {
        $this->text = BlockContent::spoken($block->content);
        $this->group = RecordingGroup::of($recording?->status);
    }

    /** Reading, speaking and listening back. */
    public function seconds(): int
    {
        return 15 + (int) ceil(count(explode(' ', $this->text)) / 2.5 * 3);
    }

    public function role(): string
    {
        return trim("{$this->casting->character->name} {$this->casting->generation?->letter}");
    }

    public static function hash(string $text): string
    {
        return md5($text);
    }
}
