<?php

namespace App\Models;

use App\Support\Job;
use App\Support\LocalClock;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * The one address with which a whole group can ask to take part. It gives no
 * access to anything.
 *
 * @property int $id
 * @property int $production_id
 * @property string $token
 * @property string $until the last day it works
 * @property list<string> $options the keys of App\Support\Job
 * @property-read Production $production
 */
#[Fillable(['until', 'options'])]
#[Hidden(['token'])]
class JoinLink extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    /**
     * @return BelongsTo<Production, $this>
     */
    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }

    public static function findOpen(string $token): ?self
    {
        $link = self::query()->with('production')->where('token', $token)->first();

        return $link?->isOpen() === true ? $link : null;
    }

    public function isOpen(): bool
    {
        return $this->until >= LocalClock::today() && $this->production->closed_at === null;
    }

    public function renew(): void
    {
        $this->token = Str::random(24);
    }

    public function url(): string
    {
        return route('join.show', $this->token);
    }

    /**
     * What can still be chosen: a job of the production's own may be gone.
     *
     * @return array<string, string> the label by key
     */
    public function jobs(): array
    {
        return array_intersect_key(Job::options($this->production), array_flip($this->options));
    }
}
