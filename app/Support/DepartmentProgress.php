<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Enums\Department;
use App\Enums\StatusGroup;
use App\Models\Production;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Done and total per department. What is no longer in the script counts for
 * neither.
 */
class DepartmentProgress
{
    /** @var Collection<int, Workable&Model> */
    private readonly Collection $work;

    /**
     * @param  Collection<int, Workable&Model>|null  $work  all of it, when it was already read
     */
    public function __construct(Production $production, ?Collection $work = null)
    {
        $this->work = ($work ?? DepartmentWork::of($production))->reject(fn (Workable $work) => $work->isOrphaned());
    }

    /**
     * @return array{done: int, total: int}
     */
    public function of(Department $department): array
    {
        $work = $this->work->filter(fn (Workable $work) => $work->department() === $department);

        return [
            'done' => $work->filter(fn (Workable $work) => $work->statusGroup() === StatusGroup::Done)->count(),
            'total' => $work->count(),
        ];
    }
}
