<?php

namespace App\Policies;

use App\Enums\AnnotationType;
use App\Enums\Department;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\Response;

/**
 * Rights apply per production. Someone who is not a member gets a 404, so
 * that a guessed URL does not reveal that a production exists.
 */
class ProductionPolicy
{
    public function create(User $user): bool
    {
        return $user->can_create_productions;
    }

    /**
     * Also covers reading the script.
     */
    public function view(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn () => true);
    }

    public function editScript(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canEditScript());
    }

    /**
     * The board with ideas and the scene plan. For the others there is no such
     * page, so that its address tells them nothing.
     */
    public function seePlan(User $user, Production $production): Response
    {
        return $production->memberFor($user)?->canEditScript() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * A closed production keeps its plan as it was.
     */
    public function changePlan(User $user, Production $production): Response
    {
        $response = $this->seePlan($user, $production);

        return $response->allowed() && $production->closed_at !== null ? Response::deny() : $response;
    }

    /**
     * Who the characters are, and who may read which part of it. The others
     * get the same answer whether something is there or not.
     */
    public function changeDossiers(User $user, Production $production): Response
    {
        return $this->changePlan($user, $production);
    }

    public function annotate(User $user, Production $production, AnnotationType $type): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canAnnotate($type));
    }

    /**
     * Keeping the lists of a department: props, scenery, or cues at the start.
     */
    public function manageDepartment(User $user, Production $production, Department|string $department): Response
    {
        $subject = $department instanceof Department ? $department : Department::from($department);

        return $this->check($user, $production, fn (ProductionMember $member) => $member->canManage($subject));
    }

    public function comment(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn () => true);
    }

    public function createRevision(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canCreateRevision());
    }

    public function manageMembers(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canManageMembers());
    }

    public function close(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canReviewRecordings());
    }

    public function plan(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canPlan());
    }

    /**
     * Dividing the tasks, and the cleaning up after an evening. What is over
     * stays as it was.
     */
    public function arrangeWork(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canPlan() && $production->closed_at === null);
    }

    /**
     * Making the list for the cleaning up. The others are not told that there
     * is one.
     */
    public function makeCleanup(User $user, Production $production): Response
    {
        return $production->memberFor($user)?->canPlan() ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Choosing, collecting and bringing back. The others are not told that
     * there is an inventory.
     */
    public function useInventory(User $user, Production $production): Response
    {
        return $production->memberFor($user)?->canUseInventory($production) ? Response::allow() : Response::denyAsNotFound();
    }

    public function overseePlanning(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canOverseePlanning());
    }

    /**
     * Recording lines is for whoever has a part, whatever else they do.
     */
    public function record(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canRecord());
    }

    /**
     * How far the players are with recording and practising.
     */
    public function reviewRecordings(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canReviewRecordings());
    }

    /**
     * The recordings of the numbers: the director and the band.
     */
    public function manageMusic(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canManageMusic());
    }

    /**
     * To whoever adds them, and to whoever practises.
     */
    public function hearMusic(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canManageMusic() || $member->canPractice());
    }

    /**
     * Which voice of the server a character has.
     */
    public function chooseVoices(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canReviewRecordings());
    }

    /**
     * Practising is for whoever has a part, and for the director.
     */
    public function practice(User $user, Production $production): Response
    {
        return $this->check($user, $production, fn (ProductionMember $member) => $member->canPractice());
    }

    /**
     * @param  Closure(ProductionMember): bool  $allows
     */
    private function check(User $user, Production $production, Closure $allows): Response
    {
        $member = $production->memberFor($user);

        if ($member === null) {
            return Response::denyAsNotFound();
        }

        return $allows($member) ? Response::allow() : Response::deny();
    }
}
