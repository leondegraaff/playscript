<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Not public, also not by its address: App\Support\CharacterDossier says who
 * may see it.
 *
 * @property int $id
 * @property int $production_id
 * @property int $character_id
 * @property string $path
 * @property string|null $caption
 * @property bool $is_shared
 * @property bool $is_portrait one at most for each character
 * @property int $position
 * @property int|null $uploaded_by
 */
#[Fillable(['production_id', 'path', 'caption', 'is_shared', 'is_portrait', 'position', 'uploaded_by'])]
class CharacterImage extends Model
{
    protected $attributes = ['is_shared' => false, 'is_portrait' => false, 'position' => 0];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_shared' => 'boolean', 'is_portrait' => 'boolean'];
    }

    /**
     * @return BelongsTo<Character, $this>
     */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }
}
