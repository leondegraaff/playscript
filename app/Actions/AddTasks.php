<?php

namespace App\Actions;

use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\TaskLayout;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Many tasks at once, with the groups and the periods that they name. What has
 * that name already is used as it is.
 */
class AddTasks
{
    /**
     * @param  list<array<string, mixed>>  $tasks  the columns of a task, with the names of its 'group' and 'period'
     * @param  list<array{name: string, start_date: string|null, end_date: string|null}>  $periods  when the new ones are
     */
    public function handle(Production $production, ProductionMember $by, array $tasks, array $periods): void
    {
        DB::transaction(function () use ($production, $by, $tasks, $periods): void {
            $production->lock();
            $groupIds = $production->taskGroups()->get()->mapWithKeys(fn ($group) => [TaskLayout::key($group->name) => $group->id])->all();
            $periodIds = $production->taskPeriods()->get()->mapWithKeys(fn ($period) => [TaskLayout::key($period->name) => $period->id])->all();
            $position = (int) $production->taskGroups()->max('position');
            $dates = collect($periods)->keyBy(fn (array $period) => TaskLayout::key($period['name']));

            foreach ($tasks as $task) {
                $group = $task['group'] ?? null;
                $period = $task['period'] ?? null;

                $production->tasks()->create([
                    ...Arr::except($task, ['group', 'period']),
                    'task_group_id' => $group === null ? null : $groupIds[TaskLayout::key($group)]
                        ??= $production->taskGroups()->create(['name' => $group, 'position' => ++$position])->id,
                    'task_period_id' => $period === null ? null : $periodIds[TaskLayout::key($period)]
                        ??= $production->taskPeriods()->create(['name' => $period, ...Arr::only($dates->get(TaskLayout::key($period)) ?? [], ['start_date', 'end_date'])])->id,
                    'created_by' => $by->id,
                ]);
            }
        });
    }
}
