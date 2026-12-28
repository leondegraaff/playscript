<?php

namespace App\Concerns;

use App\Enums\Department;
use App\Enums\MemberRole;
use App\Models\Production;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A form in which the director says what someone does.
 *
 * @phpstan-require-extends FormRequest
 */
trait ChoosesRoles
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    protected function roleRules(): array
    {
        /** @var Production $production */
        $production = $this->route('production');

        return [
            // Someone does something, whether in a department or not.
            'roles' => ['array', 'required_without_all:departments,custom'],
            'roles.*' => [Rule::enum(MemberRole::class)->except([MemberRole::Department, MemberRole::Custom])],
            'departments' => ['array'],
            'departments.*' => [Rule::enum(Department::class)],
            'heads' => ['array'],
            'heads.*' => [Rule::enum(Department::class)],
            'custom' => ['array'],
            'custom.*' => ['integer', Rule::exists('custom_roles', 'id')->where('production_id', $production->id)],
        ];
    }

    /**
     * For ProductionMember::setRoles(), which leaves out the head of a
     * department someone is not in.
     *
     * @return array{list<MemberRole>, list<Department>, list<Department>, list<int>}
     */
    public function roles(): array
    {
        return [
            array_map(MemberRole::from(...), array_values($this->validated('roles', []))),
            array_map(Department::from(...), array_values($this->validated('departments', []))),
            array_map(Department::from(...), array_values($this->validated('heads', []))),
            array_map(intval(...), array_values($this->validated('custom', []))),
        ];
    }
}
