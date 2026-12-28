<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * What an idea became, or what it hangs on.
 *
 * @property int $id
 * @property int $idea_id
 * @property string $usable_type scene, character or prop
 * @property int $usable_id
 * @property string|null $made_as see IdeaUses::print()
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Idea $idea
 */
#[Fillable(['usable_type', 'usable_id', 'made_as'])]
class IdeaUse extends Model
{
    /**
     * @return BelongsTo<Idea, $this>
     */
    public function idea(): BelongsTo
    {
        return $this->belongsTo(Idea::class);
    }
}
