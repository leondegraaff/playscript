<?php

namespace App\Support;

use App\Enums\GroupType;
use App\Models\Casting;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Support\Collection;

/**
 * Who is in a group. Reads the members of a production once, so that one
 * resolver can answer for many groups.
 */
class GroupResolver
{
    /** @var Collection<int, ProductionMember> */
    private Collection $members;

    public function __construct(Production $production)
    {
        $this->members = $production->members()
            ->with('castings')
            ->orderBy('display_name')
            ->orderBy('id')
            ->get()
            ->toBase();
    }

    /**
     * @return Collection<int, ProductionMember>
     */
    public function everyone(): Collection
    {
        return $this->members;
    }

    /**
     * Everyone in at least one of the groups, once.
     *
     * @param  array<int, Group>  $groups
     * @return Collection<int, ProductionMember>
     */
    public function union(array $groups): Collection
    {
        $ids = collect($groups)
            ->flatMap(fn (Group $group) => $this->members($group->type, $group->id)->pluck('id'))
            ->flip();

        return $this->members->filter(fn (ProductionMember $member) => $ids->has($member->id))->values();
    }

    /**
     * @param  string|null  $id  The id of a generation or custom role, or the value of a department.
     * @return Collection<int, ProductionMember>
     */
    public function members(GroupType $type, ?string $id = null): Collection
    {
        return $this->members->filter(fn (ProductionMember $member) => match ($type) {
            GroupType::Everyone => true,
            GroupType::Cast => $member->castings->isNotEmpty(),
            GroupType::Generation => $id !== null
                && $member->castings->contains(fn (Casting $casting) => (string) $casting->generation_id === $id),
            GroupType::SupportingCast => $member->castings->contains(fn (Casting $casting) => $casting->generation_id === null),
            GroupType::Department => $id !== null && in_array($id, array_column($member->departments(), 'value'), true),
            GroupType::Players => $member->isPlayer(),
            GroupType::CustomRole => $id !== null && in_array((int) $id, array_column($member->customRoles(), 'id'), true),
        })->values();
    }
}
