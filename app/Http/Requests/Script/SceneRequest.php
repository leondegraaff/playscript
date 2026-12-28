<?php

namespace App\Http\Requests\Script;

use App\Enums\SceneStatus;
use App\Models\Production;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SceneRequest extends FormRequest
{
    /**
     * @return array<string, array<int, ValidationRule|\Illuminate\Contracts\Validation\Rule|string>>
     */
    public function rules(): array
    {
        /** @var Production $production */
        $production = $this->route('production');

        return [
            'number' => ['required', 'string', 'max:10'],
            'title' => ['required', 'string', 'max:255'],
            'setting' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(SceneStatus::class)->except(SceneStatus::Planned)],
            'generations' => ['array'],
            'generations.*' => ['integer', Rule::exists('generations', 'id')->where('production_id', $production->id)],
            'after' => ['nullable', 'integer'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function sceneAttributes(): array
    {
        return $this->safe(['number', 'title', 'setting', 'status']);
    }

    /**
     * @return list<int>
     */
    public function generationIds(): array
    {
        return array_values(array_map(intval(...), $this->validated('generations') ?? []));
    }
}
