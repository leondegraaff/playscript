<?php

namespace App\Actions;

use App\Models\Casting;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\CastingChanged;
use App\Support\CastingPlan;
use App\Support\LookFiles;
use App\Support\LostLooks;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Makes the casting on paper the one that counts, all at once. Everyone for
 * whom something changed hears it in one message.
 */
class ConfirmCasting
{
    public function __construct(private readonly SyncAttendees $attendees) {}

    /**
     * @param  string  $seen  the fingerprint of what the director looked at
     */
    public function handle(Production $production, string $seen, bool $acceptsLosingLooks, ?int $byUserId): void
    {
        /** @var array<int, array{gained: list<string>, lost: list<string>}> $news by member */
        $news = LookFiles::during($production, fn () => DB::transaction(function () use ($production, $seen, $acceptsLosingLooks): array {
            $production->lock();
            $plan = new CastingPlan($production);

            if ($plan->fingerprint() !== $seen) {
                throw ValidationException::withMessages(['casting' => __('messages.casting_changed_meanwhile')]);
            }

            if (! $acceptsLosingLooks && LostLooks::of($plan) !== []) {
                throw ValidationException::withMessages(['accept_looks' => __('messages.casting_loses_looks')]);
            }

            $news = [];

            foreach ($plan->changes() as $change) {
                $place = ['character_id' => $change['character_id'], 'generation_id' => $change['generation_id']];
                $change['member_id'] === null
                    ? Casting::query()->where($place)->delete()
                    // The look, and what was still to arrange, go along.
                    : Casting::query()->updateOrCreate($place, ['production_member_id' => $change['member_id']]);

                foreach (['gained' => $change['member_id'], 'lost' => $change['was']] as $what => $memberId) {
                    if ($memberId !== null) {
                        $news[$memberId] ??= ['gained' => [], 'lost' => []];
                        $news[$memberId][$what][] = $change['name'];
                    }
                }
            }

            $production->castingDrafts()->delete();

            return $news;
        }));

        $this->attendees->upcoming($production);

        foreach ($production->members()->with('user')->whereKey(array_keys($news))->get() as $member) {
            /** @var ProductionMember $member */
            if ($member->user_id !== $byUserId) {
                (new CastingChanged($member, $news[$member->id]['gained'], $news[$member->id]['lost']))->send();
            }
        }
    }
}
