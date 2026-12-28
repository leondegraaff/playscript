<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * What the department says about a change of costume. The change itself
 * follows from the script; see App\Support\CostumeChangeCalculator.
 *
 * @property int $id
 * @property int $from_look_id
 * @property int $to_look_id
 * @property int $to_scene_id
 * @property int|null $to_scene_part_id
 * @property string|null $what
 * @property int|null $helper_member_id
 * @property string|null $helper_location
 * @property bool $no_help_needed
 * @property-read ProductionMember|null $helper
 */
#[Fillable(['from_look_id', 'to_look_id', 'to_scene_id', 'to_scene_part_id', 'what', 'helper_member_id', 'helper_location', 'no_help_needed'])]
class CostumeChangeNote extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['no_help_needed' => 'boolean'];
    }

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function helper(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'helper_member_id');
    }

    /** 'Mila, coulisse links' */
    public function help(): ?string
    {
        return $this->no_help_needed
            ? (string) __('messages.no_help_needed')
            : (implode(', ', array_filter([$this->helper?->display_name, $this->helper_location])) ?: null);
    }
}
