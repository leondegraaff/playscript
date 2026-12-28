<?php

namespace App\Support;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\CustomRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\RoleAssignment;

/**
 * One thing to do in a production, wherever someone chooses from them.
 */
readonly class Job
{
    public function __construct(public MemberRole $role, public ?Department $department = null, public ?int $customRoleId = null) {}

    /** How a form names it: 'actor', 'department:set' or 'custom:3'. */
    public function key(): string
    {
        return implode(':', array_filter([$this->role->value, $this->department->value ?? $this->customRoleId]));
    }

    public static function fromKey(string $key): self
    {
        [$role, $id] = [...explode(':', $key, 2), null];
        $role = MemberRole::from((string) $role);

        return new self(
            $role,
            $role === MemberRole::Department ? Department::from((string) $id) : null,
            $role === MemberRole::Custom ? (int) $id : null,
        );
    }

    /**
     * @return array{role: MemberRole, department: Department|null, custom_role_id: int|null}
     */
    public function columns(): array
    {
        return ['role' => $this->role, 'department' => $this->department, 'custom_role_id' => $this->customRoleId];
    }

    /**
     * What people can ask for. Running the production, and leading a
     * department, is something the director gives.
     *
     * @return array<string, string> the label by key
     */
    public static function options(Production $production): array
    {
        $options = [];

        foreach ([MemberRole::Actor, MemberRole::Writer] as $role) {
            $options[(new self($role))->key()] = (string) __("join.role.{$role->value}");
        }

        foreach ([Department::Set, Department::Props, Department::Tech, Department::Band, Department::Wardrobe] as $department) {
            $options[(new self(MemberRole::Department, $department))->key()] = (string) __("print.department.{$department->value}");
        }

        foreach ($production->customRoles()->get() as $custom) {
            /** @var CustomRole $custom */
            $options[(new self(MemberRole::Custom, customRoleId: $custom->id))->key()] = $custom->name;
        }

        return $options;
    }

    /**
     * What someone does, as they asked for it, with 'Regie' for who does that.
     *
     * @return list<string>
     */
    public static function labelsOf(ProductionMember $member): array
    {
        return array_values($member->roleAssignments->map(fn (RoleAssignment $does) => match (true) {
            $does->customRole !== null => $does->customRole->name,
            $does->department !== null && $does->is_head => (string) __('join.head', ['department' => __("print.department.{$does->department->value}")]),
            $does->department !== null => (string) __("print.department.{$does->department->value}"),
            default => (string) __("join.role.{$does->role->value}"),
        })->all());
    }

    /**
     * @param  array<string, string>  $labels
     * @return list<array{key: string, label: string}>
     */
    public static function toList(array $labels): array
    {
        return array_map(fn (string $key, string $label) => ['key' => $key, 'label' => $label], array_keys($labels), $labels);
    }
}
