<?php

namespace App\Support;

use App\Models\Casting;
use App\Models\Character;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * Every character per generation, with whoever plays it. A role is known by
 * its key: the character, and the generation if it has one.
 *
 * @phpstan-type Role array{key: string, character_id: int, generation_id: int|null, name: string, player: string|null, member_ids: list<int>}
 */
class Roles
{
    /**
     * @return Collection<string, Role>
     */
    public static function of(Production $production): Collection
    {
        $generations = $production->generations()->pluck('letter', 'id');
        $roles = [];

        foreach ($production->characters()->with('castings.productionMember')->get() as $character) {
            foreach ($character->castings->groupBy(fn (Casting $casting) => (string) $casting->generation_id) as $castings) {
                /** @var Casting $first */
                $first = $castings->first();
                $roles[] = self::role(
                    $character,
                    $first->generation_id,
                    $generations->get($first->generation_id),
                    $castings->map(fn (Casting $casting) => $casting->productionMember),
                );
            }

            if ($character->castings->isEmpty()) {
                $roles[] = self::role($character, null, null, collect());
            }
        }

        return collect($roles)->keyBy('key');
    }

    /**
     * The roles that a member may know of.
     *
     * @return Collection<string, Role>
     */
    public static function for(Production $production, ?ProductionMember $member): Collection
    {
        $known = $production->charactersFor($member)->pluck('id')->flip();

        return self::of($production)->filter(fn (array $role) => $known->has($role['character_id']));
    }

    /**
     * To choose from in 'Bekijk als' and on the page with documents.
     *
     * @return list<array{key: string, character_id: int, generation_id: int|null, name: string, player: string|null, is_mine: bool}>
     */
    public static function forViews(Production $production, ?ProductionMember $member): array
    {
        return array_values(self::for($production, $member)->map(function (array $role) use ($member): array {
            $isMine = in_array($member?->id, $role['member_ids'], true);
            unset($role['member_ids']);

            return [...$role, 'is_mine' => $isMine];
        })->all());
    }

    /**
     * How to name characters in a scene: 'Marilou A', or 'Marilou A + C' where
     * both play. A character without generations keeps its name.
     *
     * @param  list<int>  $characterIds
     * @param  Collection<string, Role>  $roles
     * @return list<string>
     */
    public static function names(array $characterIds, ScriptScene $scene, Collection $roles, Subjects $subjects): array
    {
        $names = [];

        foreach ($characterIds as $id) {
            $cast = $roles->where('character_id', $id)->pluck('generation_id')->all();
            $letters = array_column(array_filter($scene->generations, fn (array $generation) => in_array($generation['id'], $cast, true)), 'letter');
            $names[] = implode(' ', array_filter([$subjects->name('character', $id), implode(' + ', $letters)]));
        }

        return $names;
    }

    /**
     * @param  Collection<int, ProductionMember>  $members
     * @return Role
     */
    private static function role(Character $character, ?int $generationId, ?string $letter, Collection $members): array
    {
        return [
            'key' => implode('-', array_filter([$character->id, $generationId])),
            'character_id' => $character->id,
            'generation_id' => $generationId,
            'name' => implode(' ', array_filter([$character->name, $letter])),
            'player' => $members->pluck('display_name')->join(', ', ' '.__('messages.and').' ') ?: null,
            'member_ids' => array_values($members->map(fn (ProductionMember $member) => $member->id)->all()),
        ];
    }
}
