<?php

namespace App\Models;

use App\Concerns\IsWork;
use App\Contracts\Workable;
use App\Enums\CueKind;
use App\Enums\CueStatus;
use App\Enums\Department;
use App\Policies\WorkPolicy;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One thing for light or sound at one moment. The number only changes when
 * someone asks for it.
 *
 * @property int $id
 * @property int $production_id
 * @property CueKind $kind
 * @property int $number
 * @property string $suffix a letter for one that came in between
 * @property int|null $scene_id
 * @property string|null $mark_id the mark in the text it belongs to
 * @property int|null $music_item_id the number that it starts
 * @property string|null $script_text what the script says about it; null when added by hand
 * @property string|null $moment only when added by hand
 * @property string|null $description in the words of the department
 * @property CueStatus $status
 * @property int|null $owner_member_id
 * @property string|null $due_date
 * @property string|null $note
 * @property CarbonInterface|null $orphaned_at
 * @property-read Production $production
 * @property-read Scene|null $scene
 * @property-read ProductionMember|null $owner
 */
#[Fillable(['kind', 'scene_id', 'moment', 'description', 'status', 'owner_member_id', 'due_date', 'note'])]
#[UsePolicy(WorkPolicy::class)]
class Cue extends Model implements Workable
{
    use IsWork;

    /**
     * @var array<string, string>
     */
    protected $attributes = ['status' => CueStatus::Open->value, 'suffix' => ''];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => CueKind::class, 'status' => CueStatus::class, 'orphaned_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<Scene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }

    /** 'L2a' */
    public function label(): string
    {
        return $this->kind->letter().$this->number.$this->suffix;
    }

    public function text(): string
    {
        return $this->description ?? $this->script_text ?? '';
    }

    public function isFromScript(): bool
    {
        return $this->script_text !== null;
    }

    public function isOrphaned(): bool
    {
        return $this->orphaned_at !== null;
    }

    public function department(): Department
    {
        return Department::Tech;
    }

    public function sceneLabel(): ?string
    {
        return $this->scene === null ? null : (string) __('messages.scenes', ['numbers' => $this->scene->number]);
    }

    public function title(): string
    {
        return "{$this->label()} · ".$this->text();
    }
}
