<?php

namespace Database\Factories;

use App\Enums\SceneStatus;
use App\Models\Production;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Scene>
 */
class SceneFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'number' => (string) fake()->numberBetween(1, 99),
            'title' => fake()->words(2, true),
            'setting' => null,
            'status' => SceneStatus::Sketch,
        ];
    }
}
