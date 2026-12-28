<?php

namespace Database\Factories;

use App\Enums\CharacterKind;
use App\Models\Character;
use App\Models\Production;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Character>
 */
class CharacterFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'production_id' => Production::factory(),
            'name' => fake()->unique()->firstName(),
            'kind' => CharacterKind::Supporting,
            'position' => 0,
        ];
    }
}
