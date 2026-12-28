<?php

namespace App\Http\Requests\Productions;

use App\Enums\PartSize;
use Illuminate\Validation\Rule;

/**
 * The rules of the form in which someone says what they want to do.
 */
class ApplicationRequest
{
    /**
     * @param  array<string, string>  $jobs  to choose from
     * @return array<string, mixed>
     */
    public static function rules(array $jobs): array
    {
        return [
            'choices' => ['required', 'array'],
            'choices.*' => ['string', Rule::in(array_keys($jobs))],
            'part_size' => ['nullable', Rule::enum(PartSize::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
