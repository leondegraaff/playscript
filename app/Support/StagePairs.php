<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Enums\SceneStatus;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Production;
use App\Models\Scene;

/**
 * Who is in which scene, how much they say, and with whom they are on stage.
 * All of it follows from the script; nothing is stored.
 */
class StagePairs
{
    /** @var list<array{scene: Scene, is_planned: bool, characters: list<int>}> in the order of the evening */
    public readonly array $scenes;

    /**
     * @param  bool  $withPlan  also what is only planned; just for whoever may know of the plan
     */
    public function __construct(private readonly Production $production, bool $withPlan)
    {
        $scenes = (new ScenePlan($production))->cast();

        $this->scenes = $withPlan ? $scenes : array_values(array_map(
            // A sketch without text still has the plan for who is in it.
            fn (array $scene) => $scene['is_planned'] ? ['scene' => $scene['scene'], 'is_planned' => false, 'characters' => []] : $scene,
            array_filter($scenes, fn (array $scene) => $scene['scene']->status !== SceneStatus::Planned),
        ));
    }

    /**
     * How many scenes everyone shares with this character, the most first.
     *
     * @return array<int, int> by character
     */
    public function with(int $characterId): array
    {
        $counts = [];

        foreach ($this->pairs() as ['a' => $a, 'b' => $b, 'count' => $count]) {
            if ($a === $characterId || $b === $characterId) {
                $counts[$a === $characterId ? $b : $a] = $count;
            }
        }

        arsort($counts);

        return $counts;
    }

    /**
     * @return list<array{a: int, b: int, count: int}> the lowest id first
     */
    public function pairs(): array
    {
        $counts = [];

        foreach ($this->scenes as ['characters' => $characters]) {
            sort($characters);

            foreach ($characters as $index => $a) {
                foreach (array_slice($characters, $index + 1) as $b) {
                    $counts["{$a}-{$b}"] ??= ['a' => $a, 'b' => $b, 'count' => 0];
                    $counts["{$a}-{$b}"]['count']++;
                }
            }
        }

        return array_values($counts);
    }

    /**
     * @return array{lines: int, seconds: int}
     */
    public function text(int $characterId): array
    {
        $scenes = array_values(array_filter(array_column($this->scenes, 'scene'), fn (Scene $scene) => $scene->status !== SceneStatus::Planned));
        $clock = new SceneClock($this->production, $scenes);
        $lines = 0;
        $seconds = 0.0;

        foreach ($scenes as $scene) {
            foreach ($this->linesOf($scene, $characterId) as $index => $block) {
                ['start' => $start, 'end' => $end] = $clock->at($scene, $index);
                $lines++;
                $seconds += $end - $start;
            }
        }

        return ['lines' => $lines, 'seconds' => (int) round($seconds)];
    }

    /**
     * What is marked in the lines of a character.
     *
     * @return list<string>
     */
    public function props(int $characterId): array
    {
        $subjects = Subjects::of($this->production);

        return array_values(collect(array_column($this->scenes, 'scene'))
            ->flatMap(fn (Scene $scene) => $this->linesOf($scene, $characterId))
            ->flatMap(fn (Block $block) => $block->annotations->where('type', AnnotationType::Prop))
            ->map(fn (Annotation $annotation) => $subjects->name($annotation->subject_type, $annotation->subject_id) ?? $annotation->text)
            ->filter()
            ->unique(fn (string $name) => mb_strtolower($name))
            ->all());
    }

    /**
     * @return array<int, Block> by their place in the scene
     */
    private function linesOf(Scene $scene, int $characterId): array
    {
        return array_filter(
            array_values($scene->blocks->all()),
            fn (Block $block) => $block->type === BlockType::Dialogue && $block->character_id === $characterId,
        );
    }
}
