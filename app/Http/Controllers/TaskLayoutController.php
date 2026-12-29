<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Support\TaskLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * How the director divides the tasks: in groups, and over the year.
 */
class TaskLayoutController extends Controller
{
    public function groups(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate($this->rules());
        TaskLayout::saveGroups($production, $this->rows($data, ['id', 'name']), $this->removed($data));

        return back();
    }

    public function periods(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'rows.*.start_date' => ['nullable', 'date_format:Y-m-d'],
            'rows.*.end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:rows.*.start_date'],
        ]);
        TaskLayout::savePeriods($production, $this->rows($data, ['id', 'name', 'start_date', 'end_date']), $this->removed($data));

        return back();
    }

    /**
     * Many tasks to one period at once.
     */
    public function assign(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'tasks' => ['required', 'array', 'max:1000'],
            'tasks.*' => ['integer'],
            'task_period_id' => ['present', 'nullable', 'integer', Rule::exists('task_periods', 'id')->where('production_id', $production->id)],
        ]);
        // Only of this production; what was removed meanwhile is left out.
        $production->tasks()->reorder()->whereKey($data['tasks'])->update(['task_period_id' => $data['task_period_id']]);

        return back();
    }

    /**
     * @return array<string, list<mixed>>
     */
    private function rules(): array
    {
        return [
            'rows' => ['present', 'array', 'max:50'],
            'rows.*.id' => ['nullable', 'integer'],
            'rows.*.name' => ['required', 'string', 'max:50'],
            'removed' => ['array'],
            'removed.*' => ['integer'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return list<array<string, mixed>>
     */
    private function rows(array $data, array $fields): array
    {
        return array_values(array_map(fn (array $row) => collect($fields)->mapWithKeys(fn (string $field) => [$field => $row[$field] ?? null])->all(), $data['rows']));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private function removed(array $data): array
    {
        return array_values(array_map(intval(...), $data['removed'] ?? []));
    }
}
