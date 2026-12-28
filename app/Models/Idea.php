<?php

namespace App\Models;

use App\Support\Photos;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A card on the board with ideas: words, a link, a photo or some of those.
 * Only for whoever writes.
 *
 * @property int $id
 * @property int $production_id
 * @property int|null $idea_stack_id without one it is new
 * @property int|null $created_by
 * @property string|null $text
 * @property string|null $url
 * @property string|null $photo_path
 * @property int $position
 * @property Carbon|null $parked_at not now
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProductionMember|null $creator
 */
#[Fillable(['idea_stack_id', 'created_by', 'text', 'url', 'photo_path', 'position', 'parked_at'])]
class Idea extends Model
{
    protected static function booted(): void
    {
        static::deleted(fn (Idea $idea) => Photos::delete($idea->photo_path));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['parked_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'created_by');
    }

    /**
     * What it became, or what it hangs on.
     *
     * @return HasMany<IdeaUse, $this>
     */
    public function uses(): HasMany
    {
        return $this->hasMany(IdeaUse::class)->orderBy('id');
    }

    /**
     * @return HasMany<IdeaReply, $this>
     */
    public function replies(): HasMany
    {
        return $this->hasMany(IdeaReply::class)->orderBy('id');
    }
}
