<?php

namespace App\Policies;

use App\Contracts\Workable;
use App\Models\ProductionMember;
use App\Models\User;
use Closure;
use Illuminate\Auth\Access\Response;

/**
 * The table 'Rechten' in docs/fase-4-specificatie.md. Everyone in the
 * production reads the work; what it costs is App\Support\DepartmentCosts.
 */
class WorkPolicy
{
    public function update(User $user, Workable $work): Response
    {
        return $this->check($user, $work, fn (ProductionMember $member) => $member->canEditWork($work));
    }

    public function updateStatus(User $user, Workable $work): Response
    {
        return $this->check($user, $work, fn (ProductionMember $member) => $member->canProgressWork($work));
    }

    public function delete(User $user, Workable $work): Response
    {
        return $this->update($user, $work);
    }

    /**
     * @param  Closure(ProductionMember): bool  $allows
     */
    private function check(User $user, Workable $work, Closure $allows): Response
    {
        $member = $work->memberFor($user);

        return match (true) {
            $member === null => Response::denyAsNotFound(),
            $allows($member) => Response::allow(),
            default => Response::deny(),
        };
    }
}
