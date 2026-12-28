<?php

namespace App\Support;

use App\Models\MusicItem;
use App\Models\Scene;

/**
 * Where a number sounds: before, in or after a scene.
 */
readonly class MusicPlace
{
    public const BEFORE = 'before';

    public const IN = 'in';

    public const AFTER = 'after';

    /**
     * @param  Scene|null  $scene  null in a running order without scenes
     * @param  int|null  $blockId  the paragraph with its mark, inside a scene
     */
    public function __construct(
        public MusicItem $item,
        public ?Scene $scene,
        public string $at,
        public ?int $blockId = null,
    ) {}
}
