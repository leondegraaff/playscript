<?php

namespace App\Models;

use App\Enums\BlockType;
use Database\Factories\BlockFactory;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One paragraph of the script.
 *
 * @property int $id
 * @property int $scene_id
 * @property string $uid
 * @property int|null $scene_part_id
 * @property BlockType $type
 * @property int|null $character_id
 * @property int|null $generation_id only where a scene has more than one
 * @property string|null $speaker
 * @property bool $is_literal
 * @property list<array<string, mixed>> $content
 * @property string $plain_text
 * @property int $position
 * @property int $version
 * @property int|null $changed_in_revision
 * @property bool $minor_change
 * @property string|null $last_client
 * @property int|null $locked_by
 * @property Carbon|null $locked_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProductionMember|null $lockedBy
 * @property-read Collection<int, Annotation> $annotations
 */
#[Unguarded]
class Block extends Model
{
    /** @use HasFactory<BlockFactory> */
    use HasFactory;

    public const LOCK_SECONDS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BlockType::class,
            'is_literal' => 'boolean',
            'minor_change' => 'boolean',
            'content' => 'array',
            'locked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Scene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }

    /**
     * @return BelongsTo<Character, $this>
     */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    /**
     * @return HasMany<Annotation, $this>
     */
    public function annotations(): HasMany
    {
        return $this->hasMany(Annotation::class)->orderBy('id');
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function lockedBy(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'locked_by');
    }

    public function isLocked(): bool
    {
        return $this->locked_by !== null
            && $this->locked_at !== null
            && $this->locked_at->isAfter(now()->subSeconds(self::LOCK_SECONDS));
    }

    public function isLockedForOthersThan(ProductionMember $member): bool
    {
        return $this->locked_by !== $member->id && $this->isLocked();
    }
}
