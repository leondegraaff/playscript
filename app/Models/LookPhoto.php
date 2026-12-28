<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Not public: only who may see the look sees its photos.
 *
 * @property int $id
 * @property int $look_id
 * @property string $path
 * @property int|null $uploaded_by
 * @property-read Look $look
 */
#[Fillable(['path', 'uploaded_by'])]
class LookPhoto extends Model
{
    /**
     * @return BelongsTo<Look, $this>
     */
    public function look(): BelongsTo
    {
        return $this->belongsTo(Look::class);
    }
}
