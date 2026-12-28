<?php

namespace App\Http\Requests\Productions;

use App\Concerns\ChoosesRoles;
use Illuminate\Contracts\Validation\Rule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MemberRequest extends FormRequest
{
    use ChoosesRoles;

    /**
     * @return array<string, array<int, ValidationRule|Rule|string>>
     */
    public function rules(): array
    {
        return [
            'display_name' => ['required', 'string', 'max:255'],
            ...$this->roleRules(),
            'email' => ['nullable', 'string', 'email', 'max:255'],
        ];
    }
}
