<?php

namespace App\Support;

use App\Models\Production;
use App\Models\TaskGroup;
use App\Models\TaskPeriod;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The groups and the periods that the tasks of a production are divided in.
 */
class TaskLayout
{
    /**
     * For the forms and the list.
     *
     * @return array{taskGroups: list<array<string, mixed>>, taskPeriods: list<array<string, mixed>>}
     */
    public static function of(Production $production): array
    {
        return [
            'taskGroups' => array_values($production->taskGroups()->get()->map->only('id', 'name')->all()),
            'taskPeriods' => array_values($production->taskPeriods()->get()->map->only('id', 'name', 'start_date', 'end_date')->all()),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $rows  with an id for those that are there already
     * @param  list<int>  $removed
     */
    public static function saveGroups(Production $production, array $rows, array $removed): void
    {
        self::save($production, $production->taskGroups(), array_map(
            fn (array $row, int $position) => [...$row, 'position' => $position], $rows, array_keys($rows),
        ), $removed);
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<int>  $removed
     */
    public static function savePeriods(Production $production, array $rows, array $removed): void
    {
        self::save($production, $production->taskPeriods(), $rows, $removed);
    }

    /** Whether two names are the same to people. */
    public static function key(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    /**
     * What is not named stays: someone else may just have added it. Tasks in
     * what is removed stay too, without it.
     *
     * @param  HasMany<TaskGroup, Production>|HasMany<TaskPeriod, Production>  $relation
     * @param  list<array<string, mixed>>  $rows
     * @param  list<int>  $removed
     */
    private static function save(Production $production, HasMany $relation, array $rows, array $removed): void
    {
        DB::transaction(function () use ($production, $relation, $rows, $removed): void {
            $production->lock();
            (clone $relation)->whereKey($removed)->get()->each->delete();
            $known = (clone $relation)->get()->keyBy('id');
            $kept = $known->except(array_filter(array_column($rows, 'id')))->map(fn (TaskGroup|TaskPeriod $each) => $each->name)->values()->all();
            $names = array_map(self::key(...), [...$kept, ...array_column($rows, 'name')]);

            if (count($names) !== count(array_unique($names))) {
                throw ValidationException::withMessages(['rows' => __('messages.task_names_twice')]);
            }

            foreach ($rows as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);

                // Someone else took it away meanwhile.
                if ($id !== null && ! $known->has($id)) {
                    continue;
                }

                $id === null ? (clone $relation)->create($row) : $known->get($id)?->update($row);
            }
        });
    }
}
