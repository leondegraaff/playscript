<?php

namespace Database\Factories;

use App\Models\Production;
use App\Models\Prop;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Prop>
 */
class PropFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'name' => fake()->unique()->words(2, true),
        ];
    }
}
