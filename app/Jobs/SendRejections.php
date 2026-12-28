<?php

namespace App\Jobs;

use App\Enums\RecordingStatus;
use App\Models\ProductionMember;
use App\Notifications\RecordingRejected;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Tells a player once which recordings were rejected in the last while. The
 * ones that follow before it runs go along with the first.
 */
class SendRejections implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public const WAIT_MINUTES = 10;

    public bool $deleteWhenMissingModels = true;

    public int $uniqueFor = 3600;

    public function __construct(public ProductionMember $member, public CarbonImmutable $since)
    {
        $this->afterCommit()->delay(now()->addMinutes(self::WAIT_MINUTES));
    }

    public function uniqueId(): string
    {
        return (string) $this->member->id;
    }

    public function handle(): void
    {
        $ids = $this->member->recordings()
            ->where('status', RecordingStatus::Rejected)
            ->where('reviewed_at', '>=', $this->since)
            ->pluck('id');

        if ($ids->isNotEmpty()) {
            (new RecordingRejected($this->member, array_values($ids->all())))->send();
        }
    }
}
