<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Enums\ClipKind;
use App\Models\Block;
use App\Models\TtsClip;

/**
 * What the voice of the server has to say for a paragraph.
 */
readonly class Speech
{
    public const NARRATOR = 'narrator';

    public string $hash;

    private function __construct(
        public Block $block,
        public ClipKind $kind,
        public string $voice,
        public string $text,
    ) {
        $this->hash = md5((string) json_encode([$text, self::sound($voice)]));
    }

    /**
     * Null for what nobody says: free text, a line of someone unknown, or one
     * without a word in it.
     *
     * @param  array<int, string>  $voices  per character
     */
    public static function of(Block $block, array $voices): ?self
    {
        $speech = match (true) {
            $block->type === BlockType::Direction => new self($block, ClipKind::Direction, self::NARRATOR, trim($block->plain_text)),
            $block->type === BlockType::Dialogue && isset($voices[$block->character_id]) => new self($block, ClipKind::Line, $voices[$block->character_id], BlockContent::spoken($block->content)),
            default => null,
        };

        return $speech !== null && preg_match('/[\p{L}\p{N}]/u', $speech->text) === 1 ? $speech : null;
    }

    public function fits(?TtsClip $clip): bool
    {
        return $clip !== null && $clip->kind === $this->kind && $clip->voice === $this->voice && $clip->text_hash === $this->hash;
    }

    /**
     * @return array{model: string, pitch: float, length: float}
     */
    public static function sound(string $voice): array
    {
        return config($voice === self::NARRATOR ? 'voices.narrator' : "voices.characters.{$voice}");
    }
}
