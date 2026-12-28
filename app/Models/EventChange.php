<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * What changed for one person in an event that was already published. Kept
 * for the message about it; the event itself may be gone.
 *
 * @property int $id
 * @property int $production_id
 * @property int|null $event_id
 * @property int $production_member_id
 * @property string $kind added, changed or removed
 * @property array<string, int|string|null>|null $before
 * @property array<string, int|string|null>|null $after
 * @property Carbon|null $notified_at
 */
#[Fillable(['production_id', 'event_id', 'production_member_id', 'kind', 'before', 'after', 'notified_at'])]
class EventChange extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['before' => 'array', 'after' => 'array', 'notified_at' => 'datetime'];
    }
}
