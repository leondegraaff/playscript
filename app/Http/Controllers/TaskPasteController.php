<?php

namespace App\Http\Controllers;

use App\Actions\AddTasks;
use App\Enums\Department;
use App\Models\Production;
use App\Support\TaskLayout;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tasks from a spreadsheet. The page reads what was pasted; here only comes
 * what the director ticked.
 */
class TaskPasteController extends Controller
{
    private const MOST = 300;

    public function create(Production $production): Response
    {
        return Inertia::render('productions/departments/paste-tasks', [
            'members' => $production->memberOptions(),
            'taskPeriods' => TaskLayout::of($production)['taskPeriods'],
            'titles' => $production->tasks()->pluck('title'),
            'premiere' => $production->premiere_on,
        ]);
    }

    public function store(Request $request, Production $production, AddTasks $add): RedirectResponse
    {
        $data = $request->validate([
            'tasks' => ['required', 'array', 'max:'.self::MOST],
            'tasks.*.title' => ['required', 'string', 'max:100'],
            'tasks.*.department' => ['nullable', Rule::enum(Department::class)],
            'tasks.*.group' => ['nullable', 'string', 'max:50'],
            'tasks.*.period' => ['nullable', 'string', 'max:50'],
            'tasks.*.due_date' => ['nullable', 'date_format:Y-m-d'],
            'tasks.*.owner_member_id' => ['nullable', 'integer', Rule::in($production->members()->pluck('id'))],
            'tasks.*.previous_owner' => ['nullable', 'string', 'max:255'],
            'tasks.*.instructions' => ['nullable', 'string', 'max:2000'],
            'tasks.*.previous_note' => ['nullable', 'string', 'max:2000'],
            'periods' => ['present', 'array', 'max:50'],
            'periods.*.name' => ['required', 'string', 'max:50'],
            'periods.*.start_date' => ['nullable', 'date_format:Y-m-d'],
            'periods.*.end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:periods.*.start_date'],
        ]);
        $columns = ['title', 'department', 'group', 'period', 'due_date', 'owner_member_id', 'previous_owner', 'instructions', 'previous_note'];
        $add->handle(
            $production,
            $production->memberFor($request->user()) ?? abort(404),
            array_values(array_map(fn (array $task) => Arr::only($task, $columns), $data['tasks'])),
            array_values(array_map(fn (array $period) => [
                'name' => (string) $period['name'],
                'start_date' => $period['start_date'] ?? null,
                'end_date' => $period['end_date'] ?? null,
            ], $data['periods'])),
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.tasks_added', count($data['tasks']))]);

        return to_route('productions.tasks.index', [$production, 'view' => 'list']);
    }
}
