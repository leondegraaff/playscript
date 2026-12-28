<?php

namespace App\Http\Requests\Script;

use App\Enums\BlockType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A pasted script, cut into scenes by the editor. Like SyncRequest, its spaces
 * belong to the script.
 */
class ImportRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        return [
            'client' => ['required', 'string', 'max:36'],
            'scenes' => ['required', 'array', 'list', 'max:200'],
            'scenes.*.number' => ['required', 'string', 'max:10'],
            'scenes.*.title' => ['present', 'nullable', 'string', 'max:255'],
            'scenes.*.heading' => ['required', 'string', 'max:1000'],
            'scenes.*.blocks' => ['present', 'array', 'list'],
            'scenes.*.blocks.*.uid' => ['required', 'string', 'uuid'],
            'scenes.*.blocks.*.type' => ['required', Rule::enum(BlockType::class)],
            'scenes.*.blocks.*.character_id' => ['present', 'nullable', 'integer'],
            'scenes.*.blocks.*.speaker' => ['present', 'nullable', 'string', 'max:100'],
            'scenes.*.blocks.*.literal' => ['required', 'boolean'],
            'scenes.*.blocks.*.content' => ['present', 'array'],
        ];
    }
}
