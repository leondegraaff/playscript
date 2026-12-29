<?php

namespace App\Models;

use App\Enums\CleanupAudience;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Something to clean up after one evening. No task: it has no deadline and no
 * costs, and is not on the board.
 *
 * @property int $id
 * @property int $event_id
 * @property string $title
 * @property CleanupAudience $audience
 * @property string|null $destination
 * @property string|null $extra
 * @property int $position
 * @property Carbon|null $done_at
 * @property int|null $done_by
 * @property-read Event $event
 * @property-read Collection<int, ProductionMember> $members
 */
#[Fillable(['title', 'audience', 'destination', 'extra', 'position'])]
class CleanupJob extends Model
{
    protected $attributes = ['audience' => 'members'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['audience' => CleanupAudience::class, 'done_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<Event, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * @return BelongsToMany<ProductionMember, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(ProductionMember::class, 'cleanup_job_members')->orderBy('display_name');
    }
}
