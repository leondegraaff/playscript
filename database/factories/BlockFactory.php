<?php

namespace Database\Factories;

use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Block>
 */
class BlockFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $text = fake()->sentence();

        return [
            'scene_id' => Scene::factory(),
            'uid' => (string) Str::uuid(),
            'type' => BlockType::Free,
            'content' => [['type' => 'text', 'text' => $text]],
            'plain_text' => $text,
            'position' => 0,
            'version' => 1,
        ];
    }
}
