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
            'role' => ['required', Rule::enum(MemberRole::class)],
            'department' => [
                'nullable',
                'required_if:role,'.MemberRole::Department->value,
                Rule::enum(Department::class),
            ],
            'is_department_head' => ['boolean'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }

    /**
     * A department and its head only mean something for the role 'department'.
     *
     * @return array{display_name: string, role: MemberRole, department: Department|null, is_department_head: bool}
     */
    public function memberAttributes(): array
    {
        $role = MemberRole::from($this->validated('role'));

        return [
            'display_name' => $this->validated('display_name'),
            'role' => $role,
            'department' => $role === MemberRole::Department
                ? Department::from($this->validated('department'))
                : null,
            'is_department_head' => $role === MemberRole::Department && $this->boolean('is_department_head'),
        ];
    }
}
