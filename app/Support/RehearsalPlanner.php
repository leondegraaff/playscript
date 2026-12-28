<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\GroupType;
use App\Models\CandidateDate;
use App\Models\Event;
use App\Models\EventScene;
use App\Models\Generation;
use App\Models\Production;
use App\Models\Scene;
use App\Models\ScenePart;
use Closure;
use Illuminate\Support\Collection;

/**
 * What the director sees while choosing scenes for a date.
 */
class RehearsalPlanner
{
    public function __construct(
        private readonly GroupResolver $groups,
        private readonly AvailabilityMatrix $matrix,
        private readonly SceneCast $cast,
    ) {}

    /**
     * Every scene in the order of the evening, to choose from.
     *
     * @return list<array<string, mixed>>
     */
    public function scenes(): array
    {
        return array_values($this->cast->scenes->map(fn (Scene $scene) => [
            ...$scene->only('id', 'number', 'title'),
            'parts' => $scene->parts->map(fn (ScenePart $part) => $part->only('id', 'title'))->all(),
            'generations' => $scene->generations->map(fn (Generation $generation) => $generation->only('id', 'letter'))->all(),
        ])->all());
    }

    /**
     * The chosen scenes at their times. A scene lasts until the next.
     *
     * @param  list<ScenePick>  $picks
     * @return array<string, mixed>
     */
    public function evening(string $date, string $start, string $end, array $picks): array
    {
        $picks = $this->known($picks);
        usort($picks, fn (ScenePick $a, ScenePick $b) => ($a->startTime ?? $start) <=> ($b->startTime ?? $start));
        $answer = $this->answers($date, $start, $end);
        $scenes = $calls = [];
        $music = null;

        foreach ($picks as $pick) {
            $from = $pick->startTime ?? $start;
            $later = array_filter(array_map(fn (ScenePick $other) => $other->startTime, $picks), fn (?string $time) => $time !== null && $time > $from);
            $until = $later === [] ? $end : min($later);
            $scenes[$pick->key()] = SceneReadiness::between($this->cast->needs($pick), $answer, $from, $until)->toArray();

            foreach ($this->cast->members($pick) as $memberId) {
                $calls[$memberId] ??= $from;
            }

            if ($music === null && $this->cast->hasMusic($pick)) {
                $music = $from;
            }
        }

        return [
            'scenes' => (object) $scenes,
            'calls' => (object) $calls,
            'suggestions' => (new SceneSuggester($this->cast))->for($picks, $answer),
            'band_from' => $this->groups->members(GroupType::Department, Department::Band->value)->isEmpty() ? null : $music,
        ];
    }

    /**
     * Which scenes can be done on a date.
     *
     * @param  list<ScenePick>  $picks
     * @return array<string, mixed>
     */
    public function date(CandidateDate $date, array $picks): array
    {
        $answer = $this->answers($date->date, $date->start_time, $date->end_time);

        return [
            'id' => $date->id,
            'scenes' => array_values($this->cast->scenes->map(function (Scene $scene) use ($answer): array {
                $needs = $this->cast->needs(new ScenePick($scene->id));

                return [
                    ...$scene->only('id', 'number', 'title'),
                    ...SceneReadiness::on($needs, $answer)->toArray(),
                    'players' => array_values(array_filter(array_column($needs, 'name'))),
                ];
            })->all()),
            'suggestions' => (new SceneSuggester($this->cast))->for($this->known($picks), $answer),
        ];
    }

    /**
     * What is in no rehearsal yet, and the scenes more than one generation
     * plays.
     *
     * @param  Collection<int, Event>  $events
     * @return array{unplanned: list<string>, mixed: list<array{scene: string, generations: string, players: int, date: string|null}>}
     */
    public function coverage(Collection $events): array
    {
        $rows = $events->flatMap(fn (Event $event) => $event->scenes->map(
            fn (EventScene $row) => ['scene' => $row->scene_id, 'part' => $row->scene_part_id, 'date' => $event->date],
        ));
        $unplanned = $mixed = [];

        foreach ($this->cast->scenes as $scene) {
            $planned = $rows->where('scene', $scene->id);
            $left = $planned->contains('part', null) ? collect() : $scene->parts->whereNotIn('id', $planned->pluck('part'));

            if ($planned->isEmpty()) {
                $unplanned[] = $scene->number;
            } elseif ($left->isNotEmpty()) {
                $unplanned[] = "{$scene->number} ({$left->pluck('title')->join(', ')})";
            }

            if ($scene->generations->count() > 1) {
                $mixed[] = [
                    'scene' => $scene->number,
                    'generations' => $scene->generations->pluck('letter')->join(', ', ' '.__('messages.and').' '),
                    'players' => count($this->cast->needs(new ScenePick($scene->id))),
                    'date' => $planned->min('date'),
                ];
            }
        }

        return ['unplanned' => $unplanned, 'mixed' => $mixed];
    }

    /**
     * @param  list<ScenePick>  $picks
     * @return list<ScenePick>
     */
    private function known(array $picks): array
    {
        return array_values(array_filter($picks, fn (ScenePick $pick) => $this->cast->has($pick)));
    }

    /**
     * @return Closure(int): Answer
     */
    private function answers(string $date, string $start, string $end): Closure
    {
        return fn (int $memberId) => $this->matrix->on($memberId, $date, $start, $end);
    }

    public static function of(Production $production, GroupResolver $groups): self
    {
        return new self($groups, new AvailabilityMatrix($production, $groups), new SceneCast($production));
    }
}
