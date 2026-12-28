<?php

namespace App\Support;

use App\Enums\BlockType;

/**
 * One paragraph, from the script of now or from a revision.
 */
readonly class ScriptLine
{
    /**
     * @param  list<array<string, mixed>>  $content
     * @param  int|null  $changed  the revision in which the words last changed
     * @param  int|null  $generationId  who says it, where a scene has more than one
     */
    public function __construct(
        public string $uid,
        public BlockType $type,
        public ?int $characterId,
        public ?string $speaker,
        public ?int $partId,
        public array $content,
        public string $text,
        public ?int $changed = null,
        public ?int $generationId = null,
    ) {}
}
