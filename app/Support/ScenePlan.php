<?php

namespace App\Support;

use App\Models\Block;
use App\Models\Character;
use App\Models\Comment;
use App\Models\Cue;
use App\Models\EventScene;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Models\SceneTiming;
use App\Models\SetState;
use App\Models\TechState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * The evening with the scenes that are not written yet. As soon as a scene has
 * text, that says who is in it; the plan only shows the difference.
 *
 * @phpstan-type Planned array{scene: Scene, seconds: int|null, in_text: list<int>|null}
 */
class ScenePlan
{
    /** @var Collection<int, Character> */
    public readonly Collection $characters;

    /** @var list<Planned|array{music: MusicItem}> by the row in the running order */
    private array $items = [];

    /** @var list<int> */
    private array $rowIds = [];

    public function __construct(private readonly Production $production)
    {
        $subjects = Subjects::of($production);
        $this->characters = $subjects->characters->toBase();
        $scenes = $production->planScenes()->with(['parts', 'generations', 'blocks.annotations', 'plannedCharacters'])->get()->keyBy('id');
        $rows = $production->planOrder()->get();
        $clock = new SceneClock($production, array_values($rows
            ->filter(fn (RunningOrderItem $row) => $row->item_type === 'scene')
            ->map(fn (RunningOrderItem $row) => $scenes[$row->item_id])
            ->all()));

        foreach ($rows as $row) {
            $this->rowIds[] = $row->id;

            if ($row->item_type !== 'scene') {
                $this->items[] = ['music' => $subjects->music[$row->item_id]];

                continue;
            }

            $scene = $scenes[$row->item_id];
            $this->items[] = [
                'scene' => $scene,
                'seconds' => $clock->expected($scene),
                'in_text' => $scene->blocks->contains(fn (Block $block) => trim($block->plain_text) !== '')
                    ? (new SceneSummary($scene->blocks, $subjects))->onStage()
                    : null,
            ];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(): array
    {
        $inUse = array_flip(self::inUse($this->production));
        $ideas = IdeaUses::byThing($this->production, 'scene');

        return array_map(fn (int $id, array $item) => [
            'id' => $id,
            'scene' => isset($item['scene']) ? [
                ...$item['scene']->only('id', 'number', 'title', 'setting', 'summary', 'planned_minutes'),
                'status' => $item['scene']->status->value,
                'is_in_use' => isset($inUse[$item['scene']->id]),
                'planned' => $item['scene']->plannedCharacters->pluck('id')->all(),
                'in_text' => $item['in_text'],
                'seconds' => $item['seconds'],
                'ideas' => $ideas[$item['scene']->id] ?? [],
            ] : null,
            'music' => isset($item['music']) ? [...$item['music']->only('id', 'title'), 'seconds' => $item['music']->seconds()] : null,
        ], $this->rowIds, $this->items);
    }

    /**
     * Who is in each scene: by its text, or else by the plan.
     *
     * @return list<array{scene: Scene, is_planned: bool, characters: list<int>}>
     */
    public function cast(): array
    {
        $scenes = array_values(array_filter($this->items, fn (array $item) => isset($item['scene'])));

        return array_map(fn (array $item) => [
            'scene' => $item['scene'],
            'is_planned' => $item['in_text'] === null,
            'characters' => $item['in_text'] ?? array_values($item['scene']->plannedCharacters->modelKeys()),
        ], $scenes);
    }

    /**
     * For a large screen, which has no buttons and says nothing about who may
     * do what.
     *
     * @return array{rows: list<array<string, mixed>>, duration: array{seconds: int, unknown: int}, characters: list<array<string, mixed>>}
     */
    public function forScreen(): array
    {
        return [
            'rows' => array_map(fn (array $row) => [
                ...$row,
                'scene' => $row['scene'] === null ? null : Arr::only($row['scene'], [
                    'id', 'number', 'title', 'setting', 'summary', 'status', 'planned', 'in_text', 'seconds',
                ]),
            ], $this->rows()),
            'duration' => $this->duration(),
            'characters' => array_values($this->characters->map(fn (Character $character) => $character->only('id', 'name'))->all()),
        ];
    }

    /**
     * How long the evening takes with its music, and how many scenes are not
     * in that because nobody knows.
     *
     * @return array{seconds: int, unknown: int}
     */
    public function duration(): array
    {
        $seconds = 0;
        $unknown = 0;

        foreach ($this->items as $item) {
            $own = isset($item['music']) ? $item['music']->seconds() : $item['seconds'];
            $seconds += $own ?? 0;
            $unknown += $own === null && isset($item['scene']) ? 1 : 0;
        }

        return compact('seconds', 'unknown');
    }

    /**
     * The started scenes that hold something: text, or the work of a
     * department, a comment or an event. Those do not become planned again,
     * because then all of that would be gone from sight.
     *
     * @return list<int>
     */
    public static function inUse(Production $production): array
    {
        $words = Block::query()->where(fn (Builder $block) => $block
            ->where('plain_text', '<>', '')
            ->orWhereNotNull('speaker')
            ->orWhereNotNull('character_id'));
        $ids = [];

        foreach ([$words, Comment::query(), Cue::query(), EventScene::query(), SceneTiming::query(), SetState::query(), TechState::query()] as $things) {
            array_push($ids, ...$things->whereIn('scene_id', $production->scenes()->select('id'))->distinct()->pluck('scene_id')->all());
        }

        return array_values(array_unique($ids));
    }
}
