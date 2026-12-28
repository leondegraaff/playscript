<?php

namespace App\Models;

use App\Enums\ClipKind;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A paragraph as the voice of the server says it. Deleting it deletes the
 * file as well.
 *
 * @property int $id
 * @property int $block_id
 * @property string $voice
 * @property ClipKind $kind
 * @property string $text_hash of the words and of how the voice sounds
 * @property string $path
 * @property int $duration_ms
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Unguarded]
class TtsClip extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => ClipKind::class];
    }

    protected static function booted(): void
    {
        static::deleted(fn (TtsClip $clip) => Recording::deleteFiles($clip->path));
    }

    /**
     * @return BelongsTo<Block, $this>
     */
    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }
}
