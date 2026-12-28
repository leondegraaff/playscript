<?php

namespace App\Models;

use App\Enums\RecordingStatus;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * The voice of a player for one line. Deleting it deletes the file as well.
 *
 * @property int $id
 * @property int|null $block_id empty while the line is cut from the script
 * @property string $block_uid
 * @property int $production_member_id
 * @property RecordingStatus $status
 * @property string|null $raw_path as the phone sent it, until it is processed
 * @property string|null $path
 * @property int|null $duration_ms
 * @property int $block_revision
 * @property string $text_hash of the words that were spoken
 * @property string|null $director_note
 * @property int|null $reviewed_by
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Unguarded]
class Recording extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => RecordingStatus::class,
            'reviewed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (Recording $recording) => self::deleteFiles($recording->raw_path, $recording->path));
    }

    public static function deleteFiles(?string ...$paths): void
    {
        $paths = array_values(array_filter($paths));

        if ($paths !== []) {
            DB::afterCommit(fn () => Storage::delete($paths));
        }
    }

    /**
     * @return BelongsTo<Block, $this>
     */
    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function productionMember(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class);
    }

    /**
     * What a screen needs of it.
     *
     * @return array<string, mixed>
     */
    public function toLine(): array
    {
        return [...$this->only('id', 'duration_ms', 'director_note'), 'status' => $this->status->value, 'tag' => $this->tag()];
    }

    /** Changes with every recording, so that a browser plays the last one. */
    public function tag(): ?string
    {
        return $this->path === null ? null : substr(md5($this->path), 0, 8);
    }
}
