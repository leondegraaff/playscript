<?php

namespace App\Models;

use App\Enums\SceneStatus;
use Database\Factories\SceneFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $production_id
 * @property string $number
 * @property string $title
 * @property string|null $setting
 * @property SceneStatus $status
 * @property int $text_version
 * @property int $comments_version
 * @property string|null $set_photo_path
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['number', 'title', 'setting', 'status'])]
class Scene extends Model
{
    /** @use HasFactory<SceneFactory> */
    use HasFactory;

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
