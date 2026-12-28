<?php

namespace App\Http\Requests\Script;

use App\Enums\BlockType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Spaces and empty texts in here belong to the script; bootstrap/app.php keeps
 * the middleware that trims input away from this route.
 */
class SyncRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        return [
            'client' => ['required', 'string', 'max:36'],
            'since' => ['required', 'integer', 'min:0'],
            'focus' => ['nullable', 'string', 'max:36'],

            'upserts' => ['array'],
            'upserts.*.uid' => ['required', 'string', 'uuid'],
            'upserts.*.base' => ['present', 'nullable', 'integer'],
            'upserts.*.type' => ['required', Rule::enum(BlockType::class)],
            'upserts.*.character_id' => ['present', 'nullable', 'integer'],
            'upserts.*.speaker' => ['present', 'nullable', 'string', 'max:100'],
            'upserts.*.literal' => ['required', 'boolean'],
            'upserts.*.minor' => ['sometimes', 'boolean'],
            'upserts.*.generation_id' => ['sometimes', 'nullable', 'integer'],
            'upserts.*.part_id' => ['present', 'nullable', 'integer'],
            'upserts.*.content' => ['present', 'array'],

            'places' => ['array'],
            'places.*.uid' => ['required', 'string', 'uuid'],
            'places.*.after' => ['present', 'nullable', 'string', 'max:36'],
            'places.*.before' => ['present', 'nullable', 'string', 'max:36'],

            'deletes' => ['array'],
            'deletes.*.uid' => ['required', 'string', 'uuid'],
            'deletes.*.base' => ['present', 'nullable', 'integer'],
        ];
    }

    /**
     * Reading along needs no right to write.
     */
    public function hasChanges(): bool
    {
        return $this->rows('upserts') !== [] || $this->rows('places') !== [] || $this->rows('deletes') !== [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function rows(string $key): array
    {
        return array_values($this->validated($key) ?? []);
    }
}
