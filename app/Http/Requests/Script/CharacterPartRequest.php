<?php

namespace App\Http\Requests\Script;

use App\Enums\DossierPart;
use App\Support\PartContent;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CharacterPartRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $kind = $this->kind();

        return [
            'kind' => ['required', Rule::enum(DossierPart::class)],
            'id' => ['nullable', 'integer'],
            'version' => ['nullable', 'integer'],
            'title' => ['nullable', 'string', 'max:100'],
            'content' => ['required', 'array'],
            'is_shared' => ['required', 'boolean', ...($kind?->canBeShared() === false ? ['declined'] : [])],
            ...($kind === null ? [] : PartContent::rules($kind)),
        ];
    }

    /**
     * A heading of one's own needs its words, unless there is nothing below it.
     *
     * @return list<callable>
     */
    public function after(): array
    {
        return [function ($validator): void {
            if ($validator->errors()->isEmpty()
                && $this->kind() === DossierPart::Custom
                && ! $this->filled('title')
                && ! PartContent::isEmpty(PartContent::clean(DossierPart::Custom, $this->array('content')))) {
                $validator->errors()->add('title', __('validation.required', ['attribute' => __('validation.attributes.title')]));
            }
        }];
    }

    public function kind(): ?DossierPart
    {
        $kind = $this->input('kind');

        return is_string($kind) ? DossierPart::tryFrom($kind) : null;
    }
}
