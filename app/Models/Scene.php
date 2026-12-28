<?php

namespace App\Models;

use App\Concerns\UsedByIdeas;
use App\Enums\SceneStatus;
use Database\Factories\SceneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * @property int $id
 * @property int $production_id
 * @property string|null $number empty as long as the scene is planned
 * @property string $title
 * @property string|null $setting
 * @property SceneStatus $status
 * @property string|null $summary what changes in this scene; only for whoever writes
 * @property int|null $planned_minutes
 * @property int $text_version
 * @property int $comments_version
 * @property string|null $set_photo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['number', 'title', 'setting', 'status', 'summary', 'planned_minutes'])]
class Scene extends Model
{
    /** @use HasFactory<SceneFactory> */
    use HasFactory;

    use UsedByIdeas;

    /** One sentence, or two. */
    public const SUMMARY_LENGTH = 280;

    /** Hides the scenes that are only planned. */
    public const STARTED = 'started';

    /**
     * A planned scene does not exist for anyone, unless a query asks for it
     * with Production::planScenes().
     */
    protected static function booted(): void
    {
        static::addGlobalScope(self::STARTED, fn (Builder $scenes) => $scenes->where('scenes.status', '<>', SceneStatus::Planned->value));
    }

    /**
     * Validation reads the table itself, past the scope above.
     */
    public static function existsIn(Production $production): Exists
    {
        return Rule::exists('scenes', 'id')
            ->where('production_id', $production->id)
            ->whereNot('status', SceneStatus::Planned->value);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => SceneStatus::class,
        ];
    }

    /**
     * One more than the highest number in use, as in nextSceneNumber().
     */
    public static function nextNumber(Production $production): string
    {
        return (string) ($production->scenes()->pluck('number')->map(fn (?string $number) => (int) $number)->push(0)->max() + 1);
    }

    /**
     * The scenes as they are played.
     *
     * @return Collection<int, Scene>
     */
    public static function inOrder(Production $production): Collection
    {
        $order = $production->runningOrder()->where('item_type', 'scene')->pluck('item_id')->flip();

        return $production->scenes()->with(['generations', 'parts'])->get()
            ->each->setRelation('production', $production)
            ->sortBy(fn (Scene $scene) => $order[$scene->id] ?? PHP_INT_MAX)
            ->values();
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsToMany<Generation, $this>
     */
    public function generations(): BelongsToMany
    {
        return $this->belongsToMany(Generation::class, 'scene_generation')->withTimestamps()->orderBy('position');
    }

    /**
     * Who the writers want in this scene. As soon as there is text, that
     * decides instead.
     *
     * @return BelongsToMany<Character, $this>
     */
    public function plannedCharacters(): BelongsToMany
    {
        return $this->belongsToMany(Character::class, 'planned_characters')->withTimestamps()->orderBy('position')->orderBy('characters.id');
    }

    /**
     * @return HasMany<ScenePart, $this>
     */
    public function parts(): HasMany
    {
        return $this->hasMany(ScenePart::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<Block, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(Block::class)->orderBy('position')->orderBy('id');
    }

    /**
     * @return HasMany<TechState, $this>
     */
    public function techStates(): HasMany
    {
        return $this->hasMany(TechState::class);
    }

    /**
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
