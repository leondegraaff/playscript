<?php

namespace App\Support;

/**
 * What is rehearsed: a scene, perhaps one part or one generation of it.
 */
readonly class ScenePick
{
    public function __construct(
        public int $sceneId,
        public ?int $partId = null,
        public ?int $generationId = null,
        public ?string $startTime = null,
    ) {}

    /** How the interface names it: '4.0.2'. */
    public function key(): string
    {
        return implode('.', [$this->sceneId, $this->partId ?? 0, $this->generationId ?? 0]);
    }

    /**
     * Reads '4.0.2@19:30,1.0.0@20:15', leaving out what is not that.
     *
     * @return list<self>
     */
    public static function parse(?string $text): array
    {
        $picks = [];

        foreach (explode(',', (string) $text) as $item) {
            if (preg_match('/^(\d+)\.(\d+)\.(\d+)(?:@(\d\d:\d\d))?$/', $item, $match) === 1) {
                $picks[] = new self((int) $match[1], (int) $match[2] ?: null, (int) $match[3] ?: null, $match[4] ?? null);
            }
        }

        return $picks;
    }
}
