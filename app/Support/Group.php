<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\GroupType;
use App\Models\CustomRole;
use App\Models\Generation;
use App\Models\Production;

/**
 * A group of members, wherever one is named: a round, an event, a signup.
 */
readonly class Group
{
    public function __construct(public GroupType $type, public ?string $id = null) {}

    /** How a form names it: 'cast', 'generation:3' or 'department:band'. */
    public function key(): string
    {
        return $this->id === null ? $this->type->value : "{$this->type->value}:{$this->id}";
    }

    public static function fromKey(string $key): self
    {
        [$type, $id] = [...explode(':', $key, 2), null];

        return new self(GroupType::from((string) $type), $id);
    }

    /**
     * @return array{group_type: GroupType, group_id: string|null}
     */
    public function columns(): array
    {
        return ['group_type' => $this->type, 'group_id' => $this->id];
    }

    /**
     * Every group of a production, to choose from.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function options(Production $production): array
    {
        $option = fn (GroupType $type, string $label, ?string $id = null) => ['key' => (new self($type, $id))->key(), 'label' => $label];

        return [
            $option(GroupType::Everyone, __('planning.group.everyone')),
            $option(GroupType::Players, __('planning.group.players')),
            $option(GroupType::Cast, __('planning.group.cast')),
            ...$production->generations()->get()->map(fn (Generation $generation) => $option(
                GroupType::Generation,
                __('planning.group.generation', ['letter' => $generation->letter]),
                (string) $generation->id,
            ))->all(),
            $option(GroupType::SupportingCast, __('planning.group.supporting_cast')),
            ...array_map(fn (Department $department) => $option(
                GroupType::Department,
                __("print.department.{$department->value}"),
                $department->value,
            ), Department::cases()),
            ...$production->customRoles()->get()->map(fn (CustomRole $custom) => $option(GroupType::CustomRole, $custom->name, (string) $custom->id))->all(),
        ];
    }
}
