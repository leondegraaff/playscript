<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Models\Comment;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\Prop;
use App\Models\Scene;
use App\Models\SetElement;
use Illuminate\Support\Collection;

/**
 * The whole script with everything every department put in it. Each mark gets
 * a number in the text and a note with that number beside it.
 *
 * @phpstan-type Note array{number: int, kind: AnnotationType, name: string|null, direction: string|null}
 * @phpstan-type Row array{line: ScriptLine, numbers: array<string, int>, notes: list<Note>, comments: Collection<int, Comment>}
 */
class FullScript
{
    /**
     * @return list<array{scene: ScriptScene, rows: list<Row>, loose: Collection<int, Comment>, before: list<string>, after: list<string>, on_stage: list<string|null>, props: list<string>, set: list<string>}>
     */
    public static function scenes(Production $production, ?int $sceneId, ChangeoverCalculator $calculator): array
    {
        $subjects = Subjects::of($production);
        $models = Scene::inOrder($production)->keyBy('id');
        $music = self::music($production);
        $closed = Comment::closedQuestions($production);
        $scenes = [];

        foreach (ScriptText::current($production, $sceneId)->scenes as $scene) {
            $model = $models[$scene->id];
            $summary = SceneSummary::of($model, $subjects);
            $comments = $model->comments()->whereNull('parent_id')->whereNull('resolved_at')->with('replies')->orderBy('id')->get()->groupBy('block_uid');
            $states = $calculator->statesIn($model);

            $scenes[] = [
                'scene' => $scene,
                'rows' => self::rows($scene, $subjects, $comments, $closed),
                // The paragraph they were about is gone.
                'loose' => $comments->toBase()->except(array_column($scene->lines, 'uid'))->flatten(1),
                'before' => $music[$scene->id]['before'],
                'after' => $music[$scene->id]['after'],
                'on_stage' => array_map(fn (int $id) => $subjects->name('character', $id), $summary->onStage()),
                'props' => array_map(fn (array $prop) => self::prop($prop['name'], $subjects->props->get($prop['id'])), $summary->props()),
                'set' => array_values($subjects->elements
                    ->filter(fn (SetElement $element) => isset($states[$element->id]))
                    ->map(fn (SetElement $element) => "{$element->name}: {$states[$element->id]['state']}")
                    ->all()),
            ];
        }

        return $scenes;
    }

    /**
     * @param  Collection<array-key, covariant Collection<int, Comment>>  $comments  by paragraph
     * @param  Collection<int, string>  $closed  questions that are answered
     * @return list<Row>
     */
    private static function rows(ScriptScene $scene, Subjects $subjects, Collection $comments, Collection $closed): array
    {
        $rows = [];
        $number = 0;

        foreach ($scene->lines as $line) {
            $numbers = [];
            $notes = [];

            foreach (BlockContent::annotations($line->content) as $mark) {
                if ($closed->contains($mark['id'])) {
                    continue;
                }

                $kind = AnnotationType::from($mark['kind']);
                $names = array_filter(array_map(fn (int $id) => $subjects->name($kind->subjectType(), $id), $mark['subjects']));
                $numbers[$mark['id']] = ++$number;
                $notes[] = [
                    'number' => $number,
                    'kind' => $kind,
                    'name' => implode(': ', array_filter([implode(', ', $names), $mark['note']])) ?: null,
                    'direction' => $mark['direction'],
                ];
            }

            $rows[] = ['line' => $line, 'numbers' => $numbers, 'notes' => $notes, 'comments' => $comments->get($line->uid) ?? new Collection];
        }

        return $rows;
    }

    private static function prop(string $name, ?Prop $prop): string
    {
        $details = implode(', ', array_filter([$prop?->location, $prop?->note]));

        return $details === '' ? $name : "{$name} ({$details})";
    }

    /**
     * The music before each scene, and after the last one.
     *
     * @return array<int, array{before: list<string>, after: list<string>}>
     */
    private static function music(Production $production): array
    {
        $result = [];
        $titles = [];
        $last = null;

        foreach ($production->runningOrder()->with('item')->get()->pluck('item') as $item) {
            if ($item instanceof MusicItem) {
                $titles[] = $item->title;
            } elseif ($item instanceof Scene) {
                $last = $item->id;
                $result[$last] = ['before' => $titles, 'after' => []];
                $titles = [];
            }
        }

        if ($last !== null) {
            $result[$last] = ['before' => $result[$last]['before'], 'after' => $titles];
        }

        return $result;
    }
}
