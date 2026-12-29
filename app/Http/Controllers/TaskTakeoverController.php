<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Support\TaskTakeover;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Taking over the tasks of an earlier production.
 */
class TaskTakeoverController extends Controller
{
    public function create(Request $request, Production $production): Response
    {
        $data = $request->validate([
            'source' => ['nullable', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $sources = TaskTakeover::sources($request->user(), $production);
        $source = isset($data['source']) ? $sources->firstWhere('slug', $data['source']) ?? abort(404) : $sources->first();
        // Once the day is known it is not asked again.
        $from = $source->premiere_on ?? $data['from'] ?? null;
        $to = $production->premiere_on ?? $data['to'] ?? null;

        return Inertia::render('productions/departments/take-over', [
            'sources' => $sources->map(fn (Production $each) => $each->only('slug', 'name')),
            'source' => $source?->slug,
            'from' => ['date' => $from, 'is_known' => $source?->premiere_on !== null],
            'to' => ['date' => $to, 'is_known' => $production->premiere_on !== null],
            'rows' => $source === null ? [] : (new TaskTakeover($source, $production, $from, $to))->rows(),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'source' => ['required', 'string'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'tasks' => ['required', 'array', 'max:1000'],
            'tasks.*' => ['integer', 'distinct'],
        ]);
        $source = TaskTakeover::sources($request->user(), $production)->firstWhere('slug', $data['source']) ?? abort(404);
        $member = $production->memberFor($request->user()) ?? abort(404);
        $count = (new TaskTakeover(
            $source,
            $production,
            $source->premiere_on ?? $data['from'] ?? null,
            $production->premiere_on ?? $data['to'] ?? null,
        ))->handle($member, array_values(array_map(intval(...), $data['tasks'])));

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice('messages.tasks_added', $count)]);

        return to_route('productions.tasks.index', [$production, 'view' => 'list']);
    }
}
