<?php

namespace App\Actions;

use App\Enums\AttendeeResponse;
use App\Models\Event;
use App\Models\ProductionMember;
use App\Models\User;
use App\Notifications\CleanupShared;
use App\Support\CleanupList;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * From here on everybody sees the list. It is told once: two people who share
 * it at the same moment send one message.
 */
class ShareCleanup
{
    public function handle(Event $event, User $by): void
    {
        $isFirst = DB::transaction(function () use ($event): bool {
            $event->production->lock();
            $event->refresh();

            if ($event->cleanup_shared_at !== null) {
                return false;
            }

            if ($event->cleanupJobs()->doesntExist()) {
                throw ValidationException::withMessages(['event_id' => __('messages.cleanup_empty')]);
            }

            $event->forceFill(['cleanup_shared_at' => now()])->save();

            return true;
        });

        if (! $isFirst || $event->date < CleanupList::day()) {
            return;
        }

        foreach (self::audience($event)->where('user_id', '!=', $by->id)->with('user')->get() as $member) {
            (new CleanupShared($member, $event))->send();
        }
    }

    /**
     * Who is there that evening, and who has a job without being called. Not
     * who cancelled.
     *
     * @return Builder<ProductionMember>
     */
    private static function audience(Event $event): Builder
    {
        $attendees = $event->attendees()->get(['production_member_id', 'response']);
        [$gone, $here] = $attendees->partition(fn ($attendee) => $attendee->response === AttendeeResponse::Cancelled);
        $named = DB::table('cleanup_job_members')->whereIn('cleanup_job_id', $event->cleanupJobs()->pluck('id'))->pluck('production_member_id');

        return ProductionMember::query()
            ->whereKey($here->pluck('production_member_id')->merge($named)->diff($gone->pluck('production_member_id'))->unique()->values()->all())
            ->whereNotNull('user_id');
    }
}
