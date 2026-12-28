<?php

namespace App\Support;

use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Models\SetElement;
use App\Models\SetState;
use Illuminate\Support\Collection;

/**
 * What changes on stage between two scenes: the difference between their
 * states. Nothing of this is stored, so it follows the running order.
 *
 * @phpstan-type State array{state: string, changed_by: string|null, inherited: bool, change_seconds: int|null}
 * @phpstan-type Change array{element_id: int, element: string, was: string|null, becomes: string, by: string|null, seconds: int|null}
 * @phpstan-type Changeover array{from: Scene, to: Scene, music: list<string>, changes: list<Change>, stays: list<string>, seconds: int|null}
 */
class ChangeoverCalculator
{
    /** @var array<int, array<int, State>> the state per scene and element */
    private array $states = [];

    /**
     * @param  list<Scene|MusicItem>  $order  the evening from start to end
     * @param  Collection<int, SetElement>  $elements
     * @param  Collection<int, SetState>  $rows
     */
    public function __construct(
        private readonly array $order,
        private readonly Collection $elements,
        Collection $rows,
    ) {
        $written = $rows->groupBy('scene_id')->map(fn (Collection $rows) => $rows->keyBy('set_element_id'));
        $current = [];

        foreach ($order as $item) {
            if ($item instanceof MusicItem) {
                continue;
            }

            foreach ($elements as $element) {
                $row = $written->get($item->id)?->get($element->id);

                if ($row !== null) {
                    $current[$element->id] = ['state' => $row->state, 'changed_by' => $row->changed_by, 'inherited' => false, 'change_seconds' => $row->change_seconds];
                } elseif (isset($current[$element->id])) {
                    $current[$element->id] = ['state' => $current[$element->id]['state'], 'changed_by' => null, 'inherited' => true, 'change_seconds' => null];
                }
            }

            $this->states[$item->id] = $current;
        }
    }

    public static function of(Production $production): self
    {
        $scenes = Scene::inOrder($production)->keyBy('id');

        $order = $production->runningOrder()->with('item')->get()
            ->map(fn (RunningOrderItem $row) => $row->item instanceof Scene ? $scenes->get($row->item->id) : $row->item)
            ->filter(fn (mixed $item) => $item instanceof Scene || $item instanceof MusicItem);

        return new self(
            array_values($order->all()),
            $production->setElements()->get(),
            SetState::query()->whereIn('scene_id', $scenes->keys())->get(),
        );
    }

    /**
     * How the stage stands in a scene, by element id.
     *
     * @return array<int, State>
     */
    public function statesIn(Scene $scene): array
    {
        return $this->states[$scene->id] ?? [];
    }

    /**
     * One for every two scenes that follow each other, also when nothing changes.
     *
     * @return list<Changeover>
     */
    public function changeovers(): array
    {
        $result = [];
        $previous = null;
        $music = [];

        foreach ($this->order as $item) {
            if ($item instanceof MusicItem) {
                $music[] = $item->title;

                continue;
            }

            if ($previous !== null) {
                $result[] = ['from' => $previous, 'to' => $item, 'music' => $music, ...$this->between($previous, $item)];
            }

            $previous = $item;
            $music = [];
        }

        return $result;
    }

    /**
     * The changes by who does them; null is the crew.
     *
     * @param  list<Change>  $changes
     * @return list<array{by: string|null, changes: list<Change>}>
     */
    public static function byPerson(array $changes): array
    {
        $groups = [];

        foreach ($changes as $change) {
            $groups[$change['by'] ?? '']['by'] = $change['by'];
            $groups[$change['by'] ?? '']['changes'][] = $change;
        }

        // The crew last: it has the longest list.
        uasort($groups, fn (array $a, array $b) => ($a['by'] === null) <=> ($b['by'] === null));

        return array_values($groups);
    }

    /**
     * @return array{changes: list<Change>, stays: list<string>, seconds: int|null}
     */
    private function between(Scene $from, Scene $to): array
    {
        $changes = [];
        $stays = [];

        foreach ($this->elements as $element) {
            $was = $this->states[$from->id][$element->id]['state'] ?? null;
            $becomes = $this->states[$to->id][$element->id] ?? null;

            if ($becomes === null) {
                continue;
            }

            if ($was === $becomes['state']) {
                $stays[] = $element->name;
            } else {
                $changes[] = ['element_id' => $element->id, 'element' => $element->name, 'was' => $was, 'becomes' => $becomes['state'], 'by' => $becomes['changed_by'], 'seconds' => $becomes['change_seconds']];
            }
        }

        // Everything moves at once, so the slowest one counts.
        return ['changes' => $changes, 'stays' => $stays, 'seconds' => collect($changes)->max('seconds')];
    }
}
