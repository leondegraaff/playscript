<?php

namespace App\Support;

/**
 * A scene with its text, from the script of now or from a revision.
 */
readonly class ScriptScene
{
    /**
     * @param  list<array{id: int, letter: string, label: string|null}>  $generations
     * @param  list<array{id: int, title: string}>  $parts
     * @param  list<ScriptLine>  $lines
     */
    public function __construct(
        public int $id,
        public string $number,
        public string $title,
        public ?string $setting,
        public array $generations,
        public array $parts,
        public array $lines,
    ) {}

    /** 'Cast A + C, 1974' */
    public function place(): string
    {
        $letters = implode(' + ', array_column($this->generations, 'letter'));

        $cast = $letters === '' ? null : (string) __('print.cast', ['letters' => $letters]);

        return implode(', ', array_filter([$cast, $this->setting]));
    }

    /**
     * The heading of a part where it starts, by the index of the line.
     *
     * @return array<int, string>
     */
    public function partTitles(): array
    {
        $titles = [];
        $previous = null;
        $ids = array_column($this->parts, 'id');

        foreach ($this->lines as $index => $line) {
            $part = array_search($line->partId, $ids, true);

            if ($line->partId !== $previous && $part !== false) {
                $titles[$index] = __('print.part', ['number' => $part + 1, 'title' => $this->parts[$part]['title']]);
            }

            $previous = $line->partId;
        }

        return $titles;
    }

    /**
     * Whether a character of this generation plays here. A scene or a role
     * without a generation is for everyone.
     */
    public function has(?int $generationId): bool
    {
        return $generationId === null
            || $this->generations === []
            || in_array($generationId, array_column($this->generations, 'id'), true);
    }
}
