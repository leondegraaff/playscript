<?php

namespace Database\Factories;

use App\Models\Generation;
use App\Models\Production;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Generation>
 */
class GenerationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'letter' => fake()->unique()->lexify('???'),
            'label' => null,
            'position' => 0,
        ];
    }
}
