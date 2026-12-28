<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * How long a scene, or one part of it, took at a run-through. With how much
 * text there was then, so that it still says something after a revision.
 *
 * @property int $id
 * @property int $scene_id
 * @property int|null $scene_part_id
 * @property int|null $event_id
 * @property int $duration_seconds
 * @property int $words
 * @property int $directions
 * @property CarbonInterface $measured_at
 */
#[Fillable(['scene_id', 'scene_part_id', 'event_id', 'duration_seconds', 'words', 'directions', 'measured_at'])]
class SceneTiming extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['measured_at' => 'datetime'];
    }
}
