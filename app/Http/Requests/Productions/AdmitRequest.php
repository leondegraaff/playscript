<?php

namespace App\Http\Requests\Productions;

use App\Concerns\ChoosesRoles;
use App\Models\Production;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Letting one or more people in, all for the same.
 */
class AdmitRequest extends FormRequest
{
    use ChoosesRoles;

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        /** @var Production $production */
        $production = $this->route('production');

        return [
            ...$this->roleRules(),
            'applications' => ['required', 'array'],
            'applications.*' => ['integer', 'distinct', Rule::exists('applications', 'id')->where('production_id', $production->id)],
            // Who was in the list already, without an account.
            'member_id' => [
                'nullable', 'integer',
                Rule::prohibitedIf(count((array) $this->input('applications')) !== 1),
                Rule::exists('production_members', 'id')->where('production_id', $production->id)->whereNull('user_id'),
            ],
        ];
    }
}
