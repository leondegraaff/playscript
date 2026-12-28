<?php

namespace App\Models;

use App\Enums\BlockType;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/**
 * A copy of a paragraph as it was. The speaker is the name as shown then.
 *
 * @property int $id
 * @property int $revision_id
 * @property int $scene_id
 * @property string $uid
 * @property int|null $scene_part_id
 * @property BlockType $type
 * @property int|null $character_id
 * @property int|null $generation_id
 * @property string|null $speaker
 * @property list<array<string, mixed>> $content
 * @property string $plain_text
 * @property int $position
 * @property int|null $changed_in_revision
 */
#[Unguarded]
class RevisionBlock extends Model
{
    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => BlockType::class,
            'content' => 'array',
        ];
    }
}
