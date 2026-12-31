<?php

namespace App\Models;

use App\Enums\RelationKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Between two characters, once; there can be more for the same two. The words
 * go for both sides. Only App\Support\CharacterDossier reads these for a page.
 *
 * @property int $id
 * @property int $production_id
 * @property int $character_id the lowest of the two
 * @property int $other_character_id
 * @property RelationKind $kind
 * @property string $label
 * @property RelationKind|null $end_kind null when it stays the same
 * @property string|null $end_label
 * @property bool $is_shared
 */
#[Fillable(['character_id', 'other_character_id', 'kind', 'label', 'end_kind', 'end_label', 'is_shared'])]
class CharacterRelation extends Model
{
    protected $attributes = ['is_shared' => false];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => RelationKind::class, 'end_kind' => RelationKind::class, 'is_shared' => 'boolean'];
    }
}
