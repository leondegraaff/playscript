<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Work that someone was given and has not been told about yet.
 *
 * @property int $id
 * @property int $production_member_id
 * @property string $work_type as in the morph map
 * @property int $work_id
 * @property-read ProductionMember $member
 */
#[Fillable(['production_member_id', 'work_type', 'work_id'])]
class WorkAssignment extends Model
{
    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class, 'production_member_id');
    }
}
