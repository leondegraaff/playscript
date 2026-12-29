<?php

namespace App\Support;

use App\Actions\PracticeCounter;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Support\Facades\Storage;

/**
 * A scene for one player to take along: what the page shows, the sounds that
 * would be heard, and a version that changes with any of those.
 */
readonly class OfflineBundle
{
    /** Goes up when the page needs something else than before. */
    private const FORMAT = 1;

    /** @var list<array<string, mixed>> */
    public array $cards;

    /** @var array<string, array{id: int, tag: string}> */
    public array $clips;

    /** @var list<string> */
    public array $roles;

    /** @var list<array{url: string, size: int}> */
    public array $files;

    public int $voices;

    public bool $hasMusic;

    public function __construct(private Production $production, private Scene $scene, private ProductionMember $member, LineCast $cast)
    {
        $scene->setRelation('production', $production);
        $practice = new PracticeScene($scene, $member, $cast);
        $this->cards = $practice->cards();
        $this->clips = $practice->clips();
        $this->roles = $practice->roles();

        $sounds = $practice->sounds($this->cards, $this->clips);
        $this->files = array_map(fn (array $sound) => [
            'url' => route($sound['route'], [$production, $sound['id'], ...array_filter(['v' => $sound['tag']])], false),
            'size' => Storage::exists($sound['path']) ? Storage::size($sound['path']) : 0,
        ], $sounds);
        $this->voices = count(array_unique(array_filter(array_column($sounds, 'speaker'))));
        $this->hasMusic = array_any($this->cards, fn (array $card) => $card['type'] === 'music');
    }

    public function revision(): ?int
    {
        return PracticeCounter::revision($this->member) ?: null;
    }

    /**
     * What the list says of it.
     *
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return [
            ...$this->scene->only('id', 'number', 'title'),
            'version' => $this->version(),
            'size' => strlen((string) json_encode($this->cards)) + array_sum(array_column($this->files, 'size')),
            'voices' => $this->voices,
            'has_music' => $this->hasMusic,
        ];
    }

    private function version(): string
    {
        return md5((string) json_encode([
            self::FORMAT,
            $this->production->slug,
            $this->production->language,
            $this->scene->only('number', 'title'),
            $this->revision(),
            $this->roles,
            $this->cards,
            $this->clips,
        ]));
    }
}
