<?php

namespace App\Support;

use App\Enums\CharacterKind;
use App\Models\Casting;
use App\Models\CastingDraft;
use App\Models\Character;
use App\Models\Generation;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * The casting on paper: what counts now, with the changes that nobody else
 * knows of. Nothing outside the page Rolverdeling reads this.
 *
 * @phpstan-type Place array{key: string, character_id: int, generation_id: int|null, name: string, member_id: int|null, was: int|null}
 */
class CastingPlan
{
    /** @var Collection<string, Place> in the order of the characters */
    public readonly Collection $places;

    /** @var Collection<int, ProductionMember> by id */
    public readonly Collection $members;

    public function __construct(private readonly Production $production)
    {
        $this->members = $production->members()->with(['castings', 'application'])->orderBy('display_name')->orderBy('id')->get()->toBase()->keyBy('id');
        $generations = $production->generations()->get()->toBase();
        $drafts = $production->castingDrafts()->get()->toBase()->keyBy(fn (CastingDraft $draft) => self::key($draft->character_id, $draft->generation_id));
        $places = [];

        foreach ($production->characters()->with('castings')->get() as $character) {
            foreach ($this->generationsOf($character, $generations) as $generation) {
                $key = self::key($character->id, $generation?->id);
                $was = $character->castings->firstWhere('generation_id', $generation?->id)?->production_member_id;
                $draft = $drafts->get($key);
                $places[$key] = [
                    'key' => $key,
                    'character_id' => $character->id,
                    'generation_id' => $generation?->id,
                    'name' => trim("{$character->name} {$generation?->letter}"),
                    'member_id' => $draft === null ? $was : $draft->production_member_id,
                    'was' => $was,
                ];
            }
        }

        $this->places = collect($places);
    }

    public static function key(int $characterId, ?int $generationId): string
    {
        return implode('-', array_filter([$characterId, $generationId]));
    }

    /**
     * What would be different, in the order of the roles.
     *
     * @return Collection<string, Place>
     */
    public function changes(): Collection
    {
        return $this->places->filter(fn (array $place) => $place['member_id'] !== $place['was']);
    }

    /** To know whether someone confirms what they saw. */
    public function fingerprint(): string
    {
        return sha1((string) json_encode($this->changes()->values()));
    }

    /** Gives a role on paper; the same as what counts leaves nothing behind. */
    public function give(string $key, ?int $memberId): void
    {
        $place = $this->places->get($key) ?? abort(404);
        $row = ['character_id' => $place['character_id'], 'generation_id' => $place['generation_id']];

        $memberId === $place['was']
            ? $this->production->castingDrafts()->where($row)->delete()
            : $this->production->castingDrafts()->updateOrCreate($row, ['production_member_id' => $memberId]);
    }

    /**
     * The same places as on the page with characters: a lead has one per
     * generation, others one for the whole play. A casting that no longer
     * fits keeps its place.
     *
     * @param  Collection<int, Generation>  $generations
     * @return list<Generation|null>
     */
    private function generationsOf(Character $character, Collection $generations): array
    {
        $isPerGeneration = $character->kind === CharacterKind::Lead && $generations->isNotEmpty();
        $isCast = fn (?int $id) => $character->castings->contains(fn (Casting $casting) => $casting->generation_id === $id);

        return [
            ...(! $isPerGeneration || $isCast(null) ? [null] : []),
            ...$generations->filter(fn (Generation $generation) => $isPerGeneration || $isCast($generation->id))->values()->all(),
        ];
    }
}
