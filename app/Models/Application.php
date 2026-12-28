<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Enums\MemberRole;
use App\Enums\PartSize;
use App\Support\Job;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * Someone who asks to take part. That is no member yet and sees nothing of
 * the production.
 *
 * @property int $id
 * @property int $production_id
 * @property int $user_id
 * @property PartSize|null $part_size only for who wants to play
 * @property string|null $note
 * @property ApplicationStatus $status
 * @property int|null $production_member_id
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property-read Production $production
 * @property-read User $user
 */
#[Fillable(['part_size', 'note', 'status', 'decided_at'])]
class Application extends Model
{
    use MassPrunable;

    /** What was declined or withdrawn goes after this. */
    private const KEPT_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['part_size' => PartSize::class, 'status' => ApplicationStatus::class, 'decided_at' => 'datetime'];
    }

    /**
     * @return Builder<Application>
     */
    public function prunable(): Builder
    {
        return self::query()
            ->whereIn('status', [ApplicationStatus::Declined, ApplicationStatus::Withdrawn])
            ->where('decided_at', '<', now()->subDays(self::KEPT_DAYS));
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<ApplicationChoice, $this>
     */
    public function choices(): HasMany
    {
        return $this->hasMany(ApplicationChoice::class)->orderBy('id');
    }

    /**
     * What someone wants to do, in place of what it was.
     *
     * @param  array{choices: list<string>, part_size?: string|null, note?: string|null}  $data
     */
    public function ask(array $data): void
    {
        $jobs = array_map(Job::fromKey(...), array_values(array_unique($data['choices'])));
        $isPlaying = in_array(MemberRole::Actor, array_map(fn (Job $job) => $job->role, $jobs), true);

        $this->fill([
            'part_size' => $isPlaying ? PartSize::tryFrom($data['part_size'] ?? '') ?? PartSize::Any : null,
            'note' => $data['note'] ?? null,
            'status' => ApplicationStatus::Open,
            'decided_at' => null,
        ])->save();
        $this->choices()->delete();
        $this->choices()->createMany(array_map(fn (Job $job) => $job->columns(), $jobs));
    }

    /** By the director, or by whoever asked. */
    public function decide(ApplicationStatus $status): void
    {
        $this->fill(['status' => $status, 'decided_at' => $status === ApplicationStatus::Open ? null : now()])->save();
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_values($this->choices->map(fn (ApplicationChoice $choice) => $choice->job()->key())->all());
    }
}
