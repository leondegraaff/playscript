<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Enums\SceneStatus;
use App\Models\Block;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Models\ScenePart;
use App\Models\SceneTiming;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * How long everything takes, in seconds from the start of the evening.
 * Measured at a run-through, or else estimated from the text. The only place
 * that knows about the pace of reading.
 *
 * @phpstan-type Step array{key: string, scene: Scene, part: ScenePart|null, part_index: int|null, start: float, end: float, words: int, directions: int, is_measured: bool}
 */
class SceneClock
{
    /** An estimate that is further off than this says too little. */
    private const RELIABLE_WITHIN = 0.25;

    /** @var list<Step> every scene, or every part of it, in the order of the evening */
    public readonly array $steps;

    public readonly ?CarbonInterface $measuredAt;

    /** @var array<int, array<int, array{float, float, int}>> start, end and step of every block, by scene and index */
    private array $blocks = [];

    /** @var array<int, int|null> the music before a scene; null when its length is not known */
    private array $music = [];

    /**
     * @param  list<Scene>  $scenes  in the order of the evening, with their parts and blocks
     */
    public function __construct(private readonly Production $production, array $scenes)
    {
        $timings = $this->timings($scenes);
        $this->measuredAt = $timings->max('measured_at');
        $this->readMusic();
        $steps = [];
        $now = 0.0;

        foreach ($scenes as $scene) {
            $now += $this->music[$scene->id] ?? 0;

            foreach ($this->split($scene) as $partIndex => $blocks) {
                $part = $partIndex === -1 ? null : $scene->parts[$partIndex];
                $key = self::key($scene->id, $part?->id);
                $words = array_sum(array_map($this->words(...), $blocks));
                $directions = count(array_filter($blocks, fn (Block $block) => $block->type === BlockType::Direction));
                $estimate = $this->estimate($words, $directions);
                $timing = $timings->get($key);
                $seconds = $timing === null ? $estimate : $this->measured($timing, $estimate);
                $start = $now;

                foreach ($blocks as $index => $block) {
                    $own = $this->estimate($this->words($block), $block->type === BlockType::Direction ? 1 : 0);
                    $end = $now + ($estimate > 0 ? $own / $estimate * $seconds : 0);
                    $this->blocks[$scene->id][$index] = [$now, $end, count($steps)];
                    $now = $end;
                }

                $now = $start + $seconds;
                $steps[] = [
                    'key' => $key, 'scene' => $scene, 'part' => $part, 'part_index' => $part === null ? null : $partIndex,
                    'start' => $start, 'end' => $now, 'words' => $words, 'directions' => $directions, 'is_measured' => $timing !== null,
                ];
            }
        }

        $this->steps = $steps;
    }

    public static function key(int $sceneId, ?int $partId): string
    {
        return implode('-', array_filter([$sceneId, $partId]));
    }

    /**
     * When a paragraph starts and ends, and which step it is in.
     *
     * @return array{start: float, end: float, step: int}
     */
    public function at(Scene $scene, int $block): array
    {
        [$start, $end, $step] = $this->blocks[$scene->id][$block];

        return compact('start', 'end', 'step');
    }

    /**
     * The time between two moments. Measured only when all of it is.
     *
     * @return array{seconds: int, is_measured: bool}
     */
    public function between(float $from, float $to): array
    {
        $steps = array_filter($this->steps, fn (array $step) => $step['start'] < $to && $step['end'] > $from);

        return [
            'seconds' => (int) round(max(0, $to - $from)),
            'is_measured' => $steps !== [] && array_filter($steps, fn (array $step) => ! $step['is_measured']) === [],
        ];
    }

    /**
     * How long a scene will take, in seconds, by the best that is known: what
     * was measured, the text once it is written out, or else what the writers
     * expect. A sketch is not all there yet, so its text says too little. Null
     * when nobody knows.
     */
    public function expected(Scene $scene): ?int
    {
        $steps = array_filter($this->steps, fn (array $step) => $step['scene']->id === $scene->id);
        $seconds = array_sum(array_map(fn (array $step) => $step['end'] - $step['start'], $steps));
        $isMeasured = array_filter($steps, fn (array $step) => ! $step['is_measured']) === [];
        $isWritten = $scene->status === SceneStatus::Written || $scene->status === SceneStatus::Processed;

        if ($seconds > 0 && ($isMeasured || $isWritten)) {
            return (int) round($seconds);
        }

        return $scene->planned_minutes === null ? null : $scene->planned_minutes * 60;
    }

    /**
     * What the script leaves between a scene and the one before it: the music
     * there. Null when nobody knows how long that is.
     */
    public function pauseBefore(Scene $scene): ?int
    {
        return $this->music[$scene->id] ?? (array_key_exists($scene->id, $this->music) ? null : 0);
    }

    /**
     * Whether the estimates come close to what was measured, where both are
     * known. Without a measurement there is nothing against them.
     */
    public function isReliable(): bool
    {
        $measured = array_filter($this->steps, fn (array $step) => $step['is_measured']);
        $took = array_sum(array_map(fn (array $step) => $step['end'] - $step['start'], $measured));
        $expected = array_sum(array_map(fn (array $step) => $this->estimate($step['words'], $step['directions']), $measured));

        return $took <= 0 || abs($expected - $took) / $took <= self::RELIABLE_WITHIN;
    }

    private function estimate(int $words, int $directions): float
    {
        return $words / $this->production->reading_wpm * 60 + $directions * $this->production->direction_seconds;
    }

    /** What it took then, for the text as it is now. */
    private function measured(SceneTiming $timing, float $estimate): float
    {
        $then = $this->estimate($timing->words, $timing->directions);

        return $then > 0 && $estimate > 0 ? $timing->duration_seconds * $estimate / $then : $timing->duration_seconds;
    }

    private function words(Block $block): int
    {
        return $block->type === BlockType::Dialogue || $block->type === BlockType::Free
            ? count(preg_split('/\s+/u', $block->plain_text, flags: PREG_SPLIT_NO_EMPTY) ?: [])
            : 0;
    }

    /**
     * The paragraphs per part, by their index in the scene. What stands
     * outside the parts goes with the one before it. -1 is a scene without.
     *
     * @return array<int, array<int, Block>>
     */
    private function split(Scene $scene): array
    {
        if ($scene->parts->isEmpty()) {
            return [-1 => array_values($scene->blocks->all())];
        }

        $split = array_fill(0, $scene->parts->count(), []);
        $current = 0;

        foreach ($scene->blocks->values() as $index => $block) {
            $part = $scene->parts->search(fn (ScenePart $part) => $part->id === $block->scene_part_id);
            $current = $part === false ? $current : (int) $part;
            $split[$current][$index] = $block;
        }

        return $split;
    }

    /**
     * The last measurement of each scene or part.
     *
     * @param  list<Scene>  $scenes
     * @return Collection<string, SceneTiming>
     */
    private function timings(array $scenes): Collection
    {
        return SceneTiming::query()
            ->whereIn('scene_id', array_map(fn (Scene $scene) => $scene->id, $scenes))
            ->orderBy('measured_at')
            ->orderBy('id')
            ->get()
            ->toBase()
            ->keyBy(fn (SceneTiming $timing) => self::key($timing->scene_id, $timing->scene_part_id));
    }

    private function readMusic(): void
    {
        $seconds = null;
        $isKnown = true;

        foreach ($this->production->runningOrder()->with('item')->get() as $row) {
            /** @var RunningOrderItem $row */
            if ($row->item instanceof MusicItem) {
                $seconds = ($seconds ?? 0) + ($row->item->seconds() ?? 0);
                $isKnown = $isKnown && $row->item->seconds() !== null;
            } elseif ($row->item instanceof Scene) {
                if ($seconds !== null) {
                    $this->music[$row->item->id] = $isKnown ? $seconds : null;
                }

                [$seconds, $isKnown] = [null, true];
            }
        }
    }
}
