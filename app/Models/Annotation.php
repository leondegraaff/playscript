<?php

namespace App\Models;

use App\Enums\AnnotationType;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One row per mark and per thing it points at. Rebuilt from the text.
 *
 * @property int $id
 * @property int $block_id
 * @property string $mark_id
 * @property AnnotationType $type
 * @property string $text
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property array{direction?: string, note?: string}|null $data
 * @property-read Block $block
 */
#[Unguarded]
class Annotation extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AnnotationType::class,
            'data' => 'array',
        ];
    }

    /**
     * @return BelongsTo<Block, $this>
     */
    public function block(): BelongsTo
    {
        return $this->belongsTo(Block::class);
    }
}
