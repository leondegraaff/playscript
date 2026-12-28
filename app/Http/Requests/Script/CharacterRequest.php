<?php

namespace App\Http\Requests\Script;

use App\Enums\CharacterKind;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CharacterRequest extends FormRequest
{
    /**
     * A colon ends the speaker of a line, so a name cannot contain one.
     *
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', 'not_regex:/:/'],
            'aliases' => ['nullable', 'string', 'max:255', 'not_regex:/:/'],
            'kind' => ['required', Rule::enum(CharacterKind::class)],
        ];
    }

    /**
     * @return list<string>
     */
    public function aliases(): array
    {
        return explode(',', $this->validated('aliases') ?? '');
    }
}
