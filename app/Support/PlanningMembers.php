<?php

namespace App\Support;

use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * Members as the planning shows them: 'Selma, Marilou A', and the groups to
 * filter on.
 */
class PlanningMembers
{
    /** @var array<int, list<string>> */
    private array $roles = [];

    /** @var array<int, list<string>> */
    private array $keys = [];

    public function __construct(Production $production, public readonly GroupResolver $groups)
    {
        foreach (Roles::of($production) as $role) {
            foreach ($role['member_ids'] as $id) {
                $this->roles[$id][] = $role['name'];
            }
        }

        foreach (Group::options($production) as ['key' => $key]) {
            $group = Group::fromKey($key);

            foreach ($groups->members($group->type, $group->id) as $member) {
                $this->keys[$member->id][] = $key;
            }
        }
    }

    public static function of(Production $production): self
    {
        return new self($production, new GroupResolver($production));
    }

    /**
     * @return array{id: int, name: string, roles: list<string>, does: list<string>, departments: list<string>, heads: list<string>, custom: list<array{id: int, name: string}>, groups: list<string>}
     */
    public function toArray(ProductionMember $member): array
    {
        return [
            'id' => $member->id,
            'name' => $member->display_name,
            'roles' => $this->rolesOf($member->id),
            ...$member->rolesToArray(),
            'groups' => $this->groupsOf($member->id),
        ];
    }

    /**
     * @return list<string>
     */
    public function rolesOf(int $memberId): array
    {
        return $this->roles[$memberId] ?? [];
    }

    /**
     * @return list<string> the keys of the groups someone is in
     */
    public function groupsOf(int $memberId): array
    {
        return $this->keys[$memberId] ?? [];
    }

    /**
     * The members whose availability and cancellations this member may see:
     * everyone for the director, the own department for its head.
     *
     * @param  Collection<int, ProductionMember>  $members
     * @return Collection<int, ProductionMember>
     */
    public static function seenBy(ProductionMember $viewer, Collection $members): Collection
    {
        return $members->filter(fn (ProductionMember $member) => $viewer->canSeeAnswersOf($member))->values();
    }
}
