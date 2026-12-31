<?php

namespace App\Support;

use App\Enums\DossierPart;
use App\Enums\SceneStatus;
use App\Models\Casting;
use App\Models\Character;
use App\Models\CharacterImage;
use App\Models\CharacterPart;
use App\Models\CharacterRelation;
use App\Models\Look;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * Who the characters are, as a member may know it. The only place that reads
 * the parts for a page or for paper: what is hidden does not leave here, and
 * nothing tells that it was left out.
 */
class CharacterDossier
{
    /** How many others to name that are often in the same scene. */
    private const TOGETHER = 3;

    /** Whether this reader knows everything. */
    private readonly bool $seesAll;

    private readonly bool $canEdit;

    private readonly bool $seesLooks;

    private readonly bool $readsNotes;

    /** @var Collection<int, Character>|null */
    private ?Collection $characters = null;

    /** @var Collection<int, int>|null */
    private ?Collection $related = null;

    /**
     * @param  bool  $asPlayer  what a player gets, also for whoever writes
     */
    public function __construct(
        private readonly Production $production,
        private readonly ProductionMember $viewer,
        bool $asPlayer = false,
    ) {
        $this->seesAll = ! $asPlayer && $viewer->canEditScript();
        // Their own they always see.
        $this->seesLooks = ! $asPlayer && $viewer->canSeeLooks();
        // The director, and not whoever only writes.
        $this->readsNotes = ! $asPlayer && $viewer->canReviewRecordings();
        $this->canEdit = $this->seesAll && $production->closed_at === null;
    }

    /**
     * Everyone this reader may know of, by id, in the order of the cast.
     *
     * @return Collection<int, Character>
     */
    public function characters(): Collection
    {
        return $this->characters ??= $this->production->charactersFor($this->seesAll ? $this->viewer : null)
            ->with(['aliases', 'parts', 'images', 'castings.productionMember', 'castings.generation'])
            ->withExists('notes')
            ->get()
            ->toBase()
            ->keyBy('id');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function cards(): array
    {
        return array_values($this->characters()->map(function (Character $character): array {
            $parts = $this->parts($character);
            $content = fn (DossierPart $kind) => Arr::first($parts, fn (array $part) => $part['kind'] === $kind->value)['content'] ?? [];

            return [
                ...$this->about($character),
                'traits' => $content(DossierPart::Traits)['traits'] ?? [],
                'parts' => count($parts),
                'players' => array_column($this->players($character), 'name'),
            ];
        })->all());
    }

    /**
     * @return array<string, mixed>
     */
    public function page(Character $character): array
    {
        $character = $this->characters()->get($character->id) ?? abort(404);

        return [
            'character' => $this->about($character),
            'parts' => $this->parts($character),
            'images' => $this->images($character),
            'relations' => $this->relationsOf($character),
            'people' => $this->people(),
            ...$this->inTheScript($character),
            'players' => $this->players($character),
            'looks' => $this->looks($character),
            'ideas' => $this->seesAll ? IdeaUses::byThing($this->production, 'character')[$character->id] ?? [] : [],
            'notes' => $this->notes($character),
            'can_edit' => $this->canEdit,
        ];
    }

    /**
     * For on paper: everything that a page shows, except the notes of the
     * players.
     *
     * @return list<array<string, mixed>>
     */
    public function papers(?int $characterId): array
    {
        $names = $this->characters()->map(fn (Character $character) => $character->name);

        return array_values($this->characters()
            ->filter(fn (Character $character) => $characterId === null || $character->id === $characterId)
            ->map(fn (Character $character) => [
                'name' => $character->name,
                'aliases' => $character->aliases->pluck('alias')->all(),
                'players' => $this->players($character),
                'parts' => array_map(fn (array $part) => [...$part, 'kind' => DossierPart::from($part['kind'])], $this->parts($character)),
                'images' => array_values($character->images->filter($this->shows(...))
                    ->sortByDesc('is_portrait')
                    ->map(fn (CharacterImage $image) => ['photo' => Photos::dataUri($image->path), 'caption' => $image->caption])
                    ->all()),
                'relations' => array_map(fn (array $relation) => [
                    ...$relation, 'with' => $names[$relation['a'] === $character->id ? $relation['b'] : $relation['a']],
                ], $this->relationsOf($character)),
                ...$this->inTheScript($character),
            ])
            ->all());
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function relationsOf(Character $character): array
    {
        return array_values(array_filter($this->relations(), fn (array $relation) => in_array($character->id, [$relation['a'], $relation['b']], true)));
    }

    /**
     * The own one always, those of others only for the director and only of
     * who has the role now.
     *
     * @return array{own: string|null, can_write: bool, players: list<array{name: string, body: string}>}
     */
    private function notes(Character $character): array
    {
        $bodies = $character->notes()
            ->when(! $this->readsNotes, fn (Builder $notes) => $notes->where('production_member_id', $this->viewer->id))
            ->pluck('body', 'production_member_id');
        $players = $character->castings->toBase()->keyBy('production_member_id');

        return [
            'own' => $bodies[$this->viewer->id] ?? null,
            'can_write' => $players->has($this->viewer->id) && $this->production->closed_at === null,
            'players' => array_values($players->except([$this->viewer->id])->intersectByKeys($bodies)->map(fn (Casting $casting) => [
                'name' => $casting->productionMember->display_name,
                'body' => $bodies[$casting->production_member_id],
            ])->all()),
        ];
    }

    /**
     * Everyone, and what they are to each other.
     *
     * @return array<string, mixed>
     */
    public function web(): array
    {
        $people = $this->characters();

        return [
            'people' => $this->people(),
            'relations' => $this->relations(),
            'pairs' => array_values(array_filter(
                (new StagePairs($this->production, $this->seesAll))->pairs(),
                fn (array $pair) => $people->has([$pair['a'], $pair['b']]),
            )),
            'can_edit' => $this->canEdit,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function people(): array
    {
        return array_values($this->characters()->map(fn (Character $character) => Arr::only($this->about($character), ['id', 'name', 'kind', 'summary', 'portrait']))->all());
    }

    /**
     * Also a shared one is unknown as long as one of the two is.
     *
     * @return list<array<string, mixed>>
     */
    private function relations(): array
    {
        return array_values($this->production->characterRelations()->get()
            ->filter(fn (CharacterRelation $relation) => ($this->seesAll || $relation->is_shared)
                && $this->characters()->has([$relation->character_id, $relation->other_character_id]))
            ->map(fn (CharacterRelation $relation) => [
                'a' => $relation->character_id,
                'b' => $relation->other_character_id,
                'kind' => $relation->kind->value,
                'label' => $relation->label,
                'end_kind' => $relation->end_kind?->value,
                'end_label' => $relation->end_label,
                ...($this->seesAll ? $relation->only('id', 'is_shared') : []),
            ])
            ->all());
    }

    /**
     * The characters that this reader plays.
     *
     * @return list<array<string, mixed>>
     */
    public function own(): array
    {
        return array_values($this->characters()
            ->filter(fn (Character $character) => $character->castings->contains('production_member_id', $this->viewer->id))
            ->map(fn (Character $character) => Arr::except($this->about($character), 'has_dossier'))
            ->all());
    }

    /**
     * What follows from the text, and for whoever writes also from the plan.
     *
     * @return array{scenes: list<array<string, mixed>>, text: array{lines: int, seconds: int}, together: list<array{name: string, count: int}>, props: list<string>}
     */
    private function inTheScript(Character $character): array
    {
        $stage = new StagePairs($this->production, $this->seesAll);
        $together = array_slice(array_intersect_key($stage->with($character->id), $this->characters()->all()), 0, self::TOGETHER, true);

        return [
            'scenes' => array_map(fn (array $scene) => [
                ...$scene['scene']->only('id', 'number', 'title'),
                'is_in' => in_array($character->id, $scene['characters'], true),
                ...($this->seesAll ? ['is_planned' => $scene['is_planned'], 'is_started' => $scene['scene']->status !== SceneStatus::Planned] : []),
            ], $stage->scenes),
            'text' => $stage->text($character->id),
            'together' => array_map(fn (int $id, int $count) => ['name' => $this->characters()[$id]->name, 'count' => $count], array_keys($together), $together),
            'props' => $stage->props($character->id),
        ];
    }

    /**
     * @return list<array{id: int, name: string, player: string}>
     */
    private function looks(Character $character): array
    {
        return array_values($this->production->looks()
            ->whereRelation('casting', 'character_id', $character->id)
            ->with(['casting.character', 'casting.generation', 'casting.productionMember'])
            ->orderBy('id')
            ->get()
            ->filter(fn (Look $look) => $this->seesLooks || $look->casting->production_member_id === $this->viewer->id)
            ->map(fn (Look $look) => ['id' => $look->id, 'name' => $look->name(), 'player' => $look->player()->display_name])
            ->all());
    }

    /** Also for whoever has the address. */
    public function shows(CharacterImage $image): bool
    {
        return $this->characters()->has($image->character_id) && ($this->seesAll || $image->is_shared);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function images(Character $character): array
    {
        return array_values($character->images->filter($this->shows(...))->map(fn (CharacterImage $image) => [
            'url' => $this->address($image),
            'caption' => $image->caption,
            ...($this->seesAll ? $image->only('id', 'is_shared', 'is_portrait') : []),
        ])->all());
    }

    private function address(CharacterImage $image): string
    {
        return route('productions.character-images.show', [$this->production, $image->character_id, $image], false);
    }

    /**
     * In the order of the page. Someone who does not write is not told that
     * there was anything to choose.
     *
     * @return list<array<string, mixed>>
     */
    private function parts(Character $character): array
    {
        $parts = $character->parts->sortBy(fn (CharacterPart $part) => [$part->kind->order(), $part->position, $part->id]);

        if ($this->seesAll) {
            return array_values($parts->map(fn (CharacterPart $part) => [
                ...$part->only('id', 'title', 'content', 'is_shared', 'version'), 'kind' => $part->kind->value,
            ])->all());
        }

        return array_values($parts
            ->filter(fn (CharacterPart $part) => $part->is_shared && $part->kind->canBeShared())
            ->map(fn (CharacterPart $part) => [
                'title' => $part->title,
                'content' => PartContent::withoutSecrets($part->kind, $part->content),
                'kind' => $part->kind->value,
            ])
            ->reject(fn (array $part) => PartContent::isEmpty($part['content']))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function about(Character $character): array
    {
        $portrait = $character->images->first(fn (CharacterImage $image) => $image->is_portrait && $this->shows($image));
        $intro = Arr::first($this->parts($character), fn (array $part) => $part['kind'] === DossierPart::Intro->value);

        return [
            'id' => $character->id,
            'name' => $character->name,
            'kind' => $character->kind->value,
            'aliases' => $character->aliases->pluck('alias')->all(),
            'summary' => $intro['content']['text'] ?? null,
            'portrait' => $portrait === null ? null : $this->address($portrait),
            // What goes with it when it is removed.
            ...($this->canEdit ? ['has_dossier' => $character->parts->isNotEmpty() || $character->images->isNotEmpty() || $character->getAttribute('notes_exists')
                || $this->related()->contains($character->id)] : []),
        ];
    }

    /**
     * @return Collection<int, int> everyone with a relation, hidden or not
     */
    private function related(): Collection
    {
        return $this->related ??= $this->production->characterRelations()->toBase()->get(['character_id', 'other_character_id'])
            ->flatMap(fn (object $pair) => [(int) $pair->character_id, (int) $pair->other_character_id]);
    }

    /**
     * @return list<array{name: string, generation: string|null}>
     */
    private function players(Character $character): array
    {
        return array_values($character->castings
            ->sortBy(fn (Casting $casting) => [$casting->generation->position ?? 0, $casting->id])
            ->map(fn (Casting $casting) => ['name' => $casting->productionMember->display_name, 'generation' => $casting->generation?->letter])
            ->all());
    }
}
