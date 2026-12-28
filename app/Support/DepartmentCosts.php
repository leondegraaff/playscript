<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Enums\Department;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * What the work costs, as far as a member may know: everything for the
 * director and the heads, the own department for its members, and for anyone
 * else only what they arrange themselves.
 */
class DepartmentCosts
{
    /** Work without a department. */
    private const GENERAL = 'general';

    /** @var Collection<int, Workable&Model> */
    private readonly Collection $work;

    /**
     * @param  Collection<int, Workable&Model>|null  $work  all of it, when it was already read
     */
    public function __construct(Production $production, ?Collection $work = null)
    {
        $this->work = $work ?? DepartmentWork::of($production);
    }

    /**
     * In cents. A department of which the member may see nothing is left out,
     * so that a zero always means that nothing was spent.
     *
     * @return array{departments: array<string, int>, total: int}
     */
    public function seenBy(ProductionMember $member): array
    {
        $departments = [];

        foreach ([...Department::cases(), null] as $department) {
            $work = $this->work->filter(fn (Workable $work) => $work->department() === $department);
            $seen = $work->filter(fn (Workable $work) => $member->canSeeCostOf($work));

            if ($seen->isNotEmpty() || $member->canSeeCosts($department)) {
                $departments[$department->value ?? self::GENERAL] = (int) $seen->sum(fn (Workable $work) => $work->costCents());
            }
        }

        return ['departments' => $departments, 'total' => array_sum($departments)];
    }
}
