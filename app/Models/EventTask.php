<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * What has to be done on a build day.
 *
 * @property int $id
 * @property int $event_id
 * @property string $title
 * @property int $position
 * @property string|null $workable_type
 * @property int|null $workable_id
 * @property-read Model|null $workable
 */
#[Fillable(['title', 'position', 'workable_type', 'workable_id'])]
class EventTask extends Model
{
    /**
     * What it is about, if that is somewhere in a list. Without it the title
     * says it all.
     *
     * @return MorphTo<Model, $this>
     */
    public function workable(): MorphTo
    {
        return $this->morphTo();
    }
}
