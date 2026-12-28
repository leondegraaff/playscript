<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Support\ScenePick;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scene, or a part of one, that is rehearsed. Without a generation every
 * generation of the scene is there.
 *
 * @property int $id
 * @property int $event_id
 * @property int $scene_id
 * @property int|null $scene_part_id
 * @property int|null $generation_id
 * @property string $start_time
 * @property int $position
 */
#[Fillable(['scene_id', 'scene_part_id', 'generation_id', 'start_time', 'position'])]
class EventScene extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['start_time' => ClockTime::class];
    }

    /**
     * @return BelongsTo<Scene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }

    /**
     * @return BelongsTo<ScenePart, $this>
     */
    public function part(): BelongsTo
    {
        return $this->belongsTo(ScenePart::class, 'scene_part_id');
    }

    /**
     * @return BelongsTo<Generation, $this>
     */
    public function generation(): BelongsTo
    {
        return $this->belongsTo(Generation::class);
    }

    public function pick(): ScenePick
    {
        return new ScenePick($this->scene_id, $this->scene_part_id, $this->generation_id, $this->start_time);
    }

    /** '4', '8 (Strand)' or '13 A'. */
    public function label(): string
    {
        return $this->scene->number
            .($this->generation === null ? '' : " {$this->generation->letter}")
            .($this->part === null ? '' : " ({$this->part->title})");
    }
}
