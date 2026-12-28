<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * How often a scene was practised, and on which day last. On purpose nothing
 * more: no moment, no duration, no timestamps.
 *
 * @property int $id
 * @property int $production_member_id
 * @property int $scene_id
 * @property int $count since the revision
 * @property string $last_practiced_on
 * @property int $since_revision 0 before the first one
 */
#[Unguarded]
class PracticeStat extends Model
{
    public $timestamps = false;

    /**
     * @return BelongsTo<ProductionMember, $this>
     */
    public function productionMember(): BelongsTo
    {
        return $this->belongsTo(ProductionMember::class);
    }

    /**
     * @return BelongsTo<Scene, $this>
     */
    public function scene(): BelongsTo
    {
        return $this->belongsTo(Scene::class);
    }
}
