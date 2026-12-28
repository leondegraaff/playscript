<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * The moment the director said: this is the script now. Never changes.
 *
 * @phpstan-type SceneData array{id: int, number: string, title: string, setting: string|null, generations: list<array{id: int, letter: string, label: string|null}>, parts: list<array{id: int, title: string}>}
 *
 * @property int $id
 * @property int $production_id
 * @property int $number
 * @property string $summary
 * @property int|null $created_by
 * @property string $author
 * @property list<SceneData> $scenes
 * @property Carbon $created_at
 */
#[Unguarded]
class Revision extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['scenes' => 'array'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return HasMany<RevisionBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(RevisionBlock::class)->orderBy('position')->orderBy('id');
    }
}
