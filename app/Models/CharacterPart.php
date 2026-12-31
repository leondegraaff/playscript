<?php

namespace App\Models;

use App\Enums\DossierPart;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A part of the dossier of a character. Only App\Support\CharacterDossier
 * reads these for a page.
 *
 * @property int $id
 * @property int $production_id
 * @property int $character_id
 * @property DossierPart $kind
 * @property string|null $title only of a heading of one's own
 * @property array<string, mixed> $content as App\Support\PartContent says
 * @property bool $is_shared
 * @property int $position among the headings of one's own
 * @property int $version
 * @property int|null $updated_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['production_id', 'kind', 'title', 'content', 'is_shared', 'position', 'version', 'updated_by'])]
class CharacterPart extends Model
{
    protected $attributes = ['is_shared' => false, 'position' => 0, 'version' => 1];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kind' => DossierPart::class, 'content' => 'array', 'is_shared' => 'boolean'];
    }

    /**
     * @return BelongsTo<Character, $this>
     */
    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }
}
