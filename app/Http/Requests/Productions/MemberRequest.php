<?php

namespace App\Http\Requests\Productions;

use App\Enums\Department;
use App\Enums\MemberRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MemberRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            // Someone does something, whether in a department or not.
            'roles' => ['array', 'required_without:departments'],
            'roles.*' => [Rule::enum(MemberRole::class)->except([MemberRole::Department])],
            'departments' => ['array'],
            'departments.*' => [Rule::enum(Department::class)],
            'heads' => ['array'],
            'heads.*' => [Rule::enum(Department::class)],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * For ProductionMember::setRoles(), which leaves out the head of a
     * department someone is not in.
     *
     * @return array{list<MemberRole>, list<Department>, list<Department>}
     */
    public function roles(): array
    {
        return [
            array_map(MemberRole::from(...), array_values($this->validated('roles', []))),
            array_map(Department::from(...), array_values($this->validated('departments', []))),
            array_map(Department::from(...), array_values($this->validated('heads', []))),
        ];
    }
}
