<?php

namespace App\Policies;

use App\Enums\RecordingStatus;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * The voice belongs to the player. Others with a part hear it as long as it
 * is good; the director hears everything.
 */
class RecordingPolicy
{
    public function listen(User $user, Recording $recording): Response
    {
        return $this->check($user, $recording, fn (ProductionMember $member) => $member->id === $recording->production_member_id
            || $member->role->canReviewRecordings()
            || ($recording->status === RecordingStatus::Ok && $member->castings()->exists()));
    }

    /**
     * Rejecting is all the director can do to it.
     */
    public function review(User $user, Recording $recording): Response
    {
        return $this->check($user, $recording, fn (ProductionMember $member) => $member->role->canReviewRecordings());
    }

    public function delete(User $user, Recording $recording): Response
    {
        return $this->check($user, $recording, fn (ProductionMember $member) => $member->id === $recording->production_member_id);
    }

    /**
     * @param  \Closure(ProductionMember): bool  $allows
     */
    private function check(User $user, Recording $recording, \Closure $allows): Response
    {
        $member = $recording->productionMember->production->memberFor($user);

        return match (true) {
            $member === null => Response::denyAsNotFound(),
            $allows($member) => Response::allow(),
            default => Response::deny(),
        };
    }
}
