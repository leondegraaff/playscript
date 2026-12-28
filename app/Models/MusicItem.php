<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A number in the running order, with a recording of the band if there is
 * one. The old recording sounds until the new one is ready.
 *
 * @property int $id
 * @property int $production_id
 * @property string $title
 * @property string|null $recording_raw_path as it was sent, until it is processed
 * @property bool $recording_failed nothing could be made of the last file
 * @property string|null $recording_path
 * @property int|null $recording_duration_ms
 * @property int|null $duration_seconds as someone filled it in
 * @property int|null $recording_uploaded_by
 * @property Carbon|null $recording_uploaded_at
 * @property bool $play_in_practice
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProductionMember|null $uploader
 */
#[Fillable(['title', 'duration_seconds'])]
class MusicItem extends Model
{
    protected $attributes = ['play_in_practice' => true, 'recording_failed' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'recording_failed' => 'boolean',
            'recording_uploaded_at' => 'datetime',
            'play_in_practice' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleted(fn (MusicItem $item) => Recording::deleteFiles($item->recording_raw_path, $item->recording_path));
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
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'recording_uploaded_by');
    }

    /** How long it takes: the recording knows, or else what was filled in. */
    public function seconds(): ?int
    {
        return $this->recording_duration_ms === null ? $this->duration_seconds : (int) round($this->recording_duration_ms / 1000);
    }

    /** Changes with every recording, so that a browser plays the last one. */
    public function tag(): ?string
    {
        return $this->recording_path === null ? null : substr(md5($this->recording_path), 0, 8);
    }
}
