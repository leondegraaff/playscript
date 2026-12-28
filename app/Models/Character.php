<?php

namespace App\Models;

use App\Concerns\UsedByIdeas;
use App\Enums\CharacterKind;
use Database\Factories\CharacterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $production_id
 * @property string $name
 * @property CharacterKind $kind
 * @property int $position
 * @property string|null $tts_voice the voice of the server; empty until it is needed
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'kind', 'position'])]
class Character extends Model
{
    /** @use HasFactory<CharacterFactory> */
    use HasFactory;

    use UsedByIdeas;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => CharacterKind::class,
        ];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return HasMany<CharacterAlias, $this>
     */
    public function aliases(): HasMany
    {
        return $this->hasMany(CharacterAlias::class)->orderBy('id');
    }

    /**
     * @return HasMany<Casting, $this>
     */
    public function castings(): HasMany
    {
        return $this->hasMany(Casting::class);
    }

    /**
     * The scenes that the writers want this character in, also when they are
     * only planned.
     *
     * @return BelongsToMany<Scene, $this>
     */
    public function plannedScenes(): BelongsToMany
    {
        return $this->belongsToMany(Scene::class, 'planned_characters')->withTimestamps()->withoutGlobalScope(Scene::STARTED);
    }
}
