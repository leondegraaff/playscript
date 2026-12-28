<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Production;
use App\Models\Scene;

/**
 * Where in the evening each casting is on stage: where they speak, and where
 * the script says that they come on or go off.
 *
 * @phpstan-type Moment array{scene: Scene, scene_index: int, part: int|null, block: int, direction: string|null}
 */
class Appearances
{
    /** @var list<Scene> in the order of the evening, with their text */
    public readonly array $scenes;

    /** @var array<int, list<Moment>> by casting */
    private array $moments = [];

    public function __construct(Production $production)
    {
        $scenes = Scene::inOrder($production)->load(['generations', 'parts', 'blocks.annotations']);
        $this->scenes = array_values($scenes->all());
        $cast = new LineCast($production);

        foreach ($this->scenes as $sceneIndex => $scene) {
            foreach ($scene->blocks->values() as $index => $block) {
                $part = $scene->parts->search(fn ($part) => $part->id === $block->scene_part_id);
                $moment = ['scene' => $scene, 'scene_index' => $sceneIndex, 'part' => $part === false ? null : (int) $part, 'block' => $index];

                foreach ($this->inBlock($block, $scene, $cast) as [$casting, $direction]) {
                    $this->moments[$casting->id][] = [...$moment, 'direction' => $direction];
                }
            }
        }
    }

    /**
     * @return list<Moment> from start to end
     */
    public function of(Casting $casting): array
    {
        return $this->moments[$casting->id] ?? [];
    }

    /** The first moment, to sort by; without one it comes last. */
    public function start(Casting $casting): int
    {
        $first = $this->of($casting)[0] ?? null;

        return $first === null ? PHP_INT_MAX : $first['scene_index'] * 100_000 + $first['block'];
    }

    /** 'Scène 8, deel 3 en scène 12, deel 2' */
    public function label(Casting $casting): string
    {
        $labels = [];

        foreach (collect($this->of($casting))->groupBy('scene_index') as $moments) {
            $scene = $moments[0]['scene'];
            $parts = $moments->pluck('part')->uniqueStrict();
            // In every part, or also outside them: then it is just the scene.
            $isWhole = $parts->containsStrict(null) || $parts->count() === $scene->parts->count();
            $labels[] = self::place($scene, $isWhole ? [] : array_values($parts->sort()->all()));
        }

        return ucfirst(collect($labels)->join(', ', ' '.__('messages.and').' '));
    }

    /**
     * @param  list<int>  $parts
     */
    public static function place(Scene $scene, array $parts): string
    {
        $scene = __('messages.scene_number', ['number' => $scene->number]);

        return $parts === [] ? (string) $scene : $scene.', '.__('messages.part_number', [
            'number' => collect($parts)->map(fn (int $part) => $part + 1)->join(', ', ' '.__('messages.and').' '),
        ]);
    }

    /**
     * @return list<array{Casting, string|null}>
     */
    private function inBlock(Block $block, Scene $scene, LineCast $cast): array
    {
        $found = [];

        if ($block->type === BlockType::Dialogue) {
            foreach ($cast->playing($block, $scene) as $casting) {
                $found[] = [$casting, null];
            }
        }

        foreach ($block->annotations->where('type', AnnotationType::Entrance) as $mark) {
            foreach ($cast->playingAs($mark->subject_id, $block, $scene) as $casting) {
                $found[] = [$casting, $mark->data['direction'] ?? 'on'];
            }
        }

        return $found;
    }
}
