<?php

namespace App\Support;

use App\Models\Scene;
use Closure;

/**
 * Which scenes go well with the ones that are chosen: they share players, ask
 * for few others, and preferably use the same set.
 */
class SceneSuggester
{
    private const LIMIT = 4;

    public function __construct(private readonly SceneCast $cast) {}

    /**
     * @param  list<ScenePick>  $picks
     * @param  Closure(int): Answer  $answer
     * @return list<array{scene_id: int, number: string, title: string, shared: int, extra: int, same_set: bool, from: string|null}>
     */
    public function for(array $picks, Closure $answer): array
    {
        $chosen = array_map(fn (ScenePick $pick) => $pick->sceneId, $picks);
        $players = array_unique(array_merge(...array_map(fn (ScenePick $pick) => $this->cast->members($pick), $picks), ...[[]]));
        $found = [];

        foreach ($this->cast->scenes as $scene) {
            /** @var Scene $scene */
            $pick = new ScenePick($scene->id);
            $needed = $this->cast->members($pick);
            $shared = count(array_intersect($needed, $players));
            $readiness = SceneReadiness::on($this->cast->needs($pick), $answer);

            if (in_array($scene->id, $chosen, true) || $shared === 0 || ! $readiness->isComplete()) {
                continue;
            }

            $found[] = [
                'scene_id' => $scene->id,
                'number' => $scene->number,
                'title' => $scene->title,
                'shared' => $shared,
                'extra' => count($needed) - $shared,
                'same_set' => array_any($chosen, fn (int $id) => $this->cast->shareSet($id, $scene->id)),
                'from' => $readiness->from,
            ];
        }

        usort($found, fn (array $a, array $b) => [$a['extra'], ! $a['same_set'], -$a['shared']] <=> [$b['extra'], ! $b['same_set'], -$b['shared']]);

        return array_slice($found, 0, self::LIMIT);
    }
}
