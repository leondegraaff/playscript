<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\CharacterKind;
use App\Models\Block;
use App\Models\Casting;
use App\Models\Character;
use App\Models\Generation;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Models\SetState;
use Illuminate\Support\Collection;

/**
 * Who is needed for a scene: whoever is in its text, as cast. Reads the whole
 * play once.
 */
class SceneCast
{
    /** @var Collection<int, Scene> by id, in the order of the evening */
    public readonly Collection $scenes;

    /** @var array<int, true> scenes with a music item right after them */
    private array $leadsToMusic = [];

    /** @var array<int, array<int, string>> the state per element, by scene */
    private array $sets = [];

    private Subjects $subjects;

    /** @var Collection<int, Collection<int, Casting>> by character */
    private Collection $castings;

    /** @var array<string, list<array{member_id: int|null, name: string|null, roles: list<string>}>> */
    private array $needs = [];

    public function __construct(Production $production)
    {
        $scenes = $production->scenes()->with(['generations', 'parts', 'blocks.annotations'])->get()->toBase()->keyBy('id');
        $order = [];
        $last = null;

        foreach ($production->runningOrder()->get() as $row) {
            /** @var RunningOrderItem $row */
            if ($row->item_type === (new MusicItem)->getMorphClass()) {
                if ($last !== null) {
                    $this->leadsToMusic[$last] = true;
                }
            } elseif ($scenes->has($row->item_id)) {
                $order[] = $last = $row->item_id;
            }
        }

        $this->scenes = $scenes->sortBy(fn (Scene $scene) => array_search($scene->id, $order, true) === false ? PHP_INT_MAX : array_search($scene->id, $order, true));
        $this->subjects = Subjects::of($production);
        $this->castings = Casting::query()
            ->whereIn('character_id', $this->subjects->characters->keys())
            ->with(['productionMember', 'generation'])
            ->orderBy('id')
            ->get()
            ->toBase()
            ->groupBy('character_id');

        foreach (SetState::query()->whereIn('scene_id', $scenes->keys())->orderBy('set_element_id')->get() as $state) {
            $this->sets[$state->scene_id][$state->set_element_id] = $state->state;
        }
    }

    /**
     * Everyone once, with the roles they are there for. A role without a
     * player has no member.
     *
     * @return list<array{member_id: int|null, name: string|null, roles: list<string>}>
     */
    public function needs(ScenePick $pick): array
    {
        return $this->needs[$pick->key()] ??= $this->find($pick);
    }

    /**
     * @return list<int>
     */
    public function members(ScenePick $pick): array
    {
        return array_values(array_filter(array_column($this->needs($pick), 'member_id')));
    }

    public function has(ScenePick $pick): bool
    {
        $scene = $this->scenes->get($pick->sceneId);

        return $scene !== null
            && ($pick->partId === null || $scene->parts->contains('id', $pick->partId))
            && ($pick->generationId === null || $scene->generations->contains('id', $pick->generationId));
    }

    /**
     * Music in the text, or right after the scene.
     */
    public function hasMusic(ScenePick $pick): bool
    {
        return ($pick->partId === null && isset($this->leadsToMusic[$pick->sceneId]))
            || $this->blocks($pick)->contains(fn (Block $block) => $block->annotations->contains('type', AnnotationType::Music));
    }

    /**
     * @return list<string> the names of the props that are marked
     */
    public function props(ScenePick $pick): array
    {
        return array_column((new SceneSummary($this->blocks($pick), $this->subjects))->props(), 'name');
    }

    public function shareSet(int $sceneId, int $otherId): bool
    {
        $setting = fn (int $id) => mb_strtolower(trim((string) $this->scenes->get($id)?->setting));

        return ($setting($sceneId) !== '' && $setting($sceneId) === $setting($otherId))
            || (isset($this->sets[$sceneId]) && $this->sets[$sceneId] === ($this->sets[$otherId] ?? null));
    }

    /**
     * @return list<array{member_id: int|null, name: string|null, roles: list<string>}>
     */
    private function find(ScenePick $pick): array
    {
        $needs = [];
        $generations = $this->scenes->get($pick->sceneId)->generations ?? collect();

        if ($pick->generationId !== null) {
            $generations = $generations->where('id', $pick->generationId);
        }

        foreach ((new SceneSummary($this->blocks($pick), $this->subjects))->onStage() as $characterId) {
            $character = $this->subjects->characters->get($characterId);
            $cast = $this->castings->get($characterId, collect());

            // A scene that is not of a generation asks for all of them.
            $playing = $cast->filter(fn (Casting $casting) => $casting->generation_id === null
                || $generations->isEmpty()
                || $generations->contains('id', $casting->generation_id));

            foreach ($playing as $casting) {
                $needs[$casting->production_member_id] ??= [
                    'member_id' => $casting->production_member_id,
                    'name' => $casting->productionMember->display_name,
                    'roles' => [],
                ];
                $needs[$casting->production_member_id]['roles'][] = trim("{$character->name} {$casting->generation?->letter}");
            }

            if ($playing->isEmpty() && $character->kind !== CharacterKind::Group) {
                $letters = $cast->isEmpty() ? '' : $generations->map(fn (Generation $generation) => $generation->letter)->join('');
                $needs["character {$characterId}"] = ['member_id' => null, 'name' => null, 'roles' => [trim("{$character->name} {$letters}")]];
            }
        }

        return array_values($needs);
    }

    /**
     * @return Collection<int, Block>
     */
    private function blocks(ScenePick $pick): Collection
    {
        $blocks = $this->scenes->get($pick->sceneId)?->blocks->toBase() ?? collect();

        return $pick->partId === null ? $blocks : $blocks->where('scene_part_id', $pick->partId);
    }
}
