<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Enums\TaskStatus;
use App\Models\Comment;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\Task;
use App\Support\DepartmentCosts;
use App\Support\TaskBoard;
use App\Support\WorkFields;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The board with all work, and the loose tasks that exist only there.
 */
class TaskController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $board = new TaskBoard($production, $member);
        $department = Department::tryFrom($request->string('department')->toString());
        $isMine = $request->boolean('mine');
        $only = in_array($request->input('only'), ['late', 'unowned'], true) ? $request->input('only') : null;
        $linked = $production->tasks()->find($request->integer('open'));

        return Inertia::render('productions/departments/tasks', [
            'columns' => $board->columns($department, $isMine, $only),
            'counts' => $board->counts(),
            'costs' => (new DepartmentCosts($production))->seenBy($member),
            'departments' => $board->departments(),
            'filter' => ['department' => $department?->value, 'mine' => $isMine, 'only' => $only],
            // Also when the board does not show it.
            'linked' => $linked === null ? null : $board->card($linked),
            'members' => $production->memberOptions(),
        ]);
    }

    public function mine(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);

        return Inertia::render('productions/tasks', [
            ...(new TaskBoard($production, $member))->mine(),
            'members' => $production->memberOptions(),
        ]);
    }

    /**
     * For a department, or for oneself.
     */
    public function store(Request $request, Production $production): RedirectResponse
    {
        $member = $this->member($request, $production);
        $data = $this->validated($request, $member, null);
        $production->tasks()->create([...$data, 'created_by' => $member->id]);

        return back();
    }

    public function update(Request $request, Production $production, Task $task): RedirectResponse
    {
        $task->update($this->validated($request, $this->member($request, $production), $task));

        return back();
    }

    public function destroy(Production $production, Task $task): RedirectResponse
    {
        $task->delete();

        return back();
    }

    /**
     * What was said about the script becomes work for the department that it
     * was sent to.
     */
    public function fromComment(Request $request, Production $production, Scene $scene, Comment $comment): RedirectResponse
    {
        $member = $this->member($request, $production);
        abort_if($comment->parent_id !== null, 404);
        abort_unless($comment->department !== null && $member->canManageWork($comment->department), 403);

        DB::transaction(function () use ($production, $scene, $comment, $member): void {
            $production->lock();

            // Two people at once make one task.
            if ($comment->refresh()->task_id !== null) {
                return;
            }

            $task = $production->tasks()->create([
                'department' => $comment->department,
                'title' => Str::limit(Str::squish(Str::before($comment->body, "\n")), 97),
                'note' => Str::limit((string) __('messages.task_from_comment', [
                    'scene' => $scene->number, 'author' => $comment->author, 'body' => $comment->body,
                ]), 1997),
                'created_by' => $member->id,
            ]);
            $comment->update(['task_id' => $task->id]);
            $scene->increment('comments_version');
        });

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }

    /**
     * Whoever does not manage the work of a department only adds what they do
     * themselves, and leaves the department as it is.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ProductionMember $member, ?Task $task): array
    {
        $department = $request->has('department')
            ? Department::tryFrom($request->string('department')->toString())
            : $task?->department;
        $isManager = $member->canManageWork($department);

        if (! $isManager && $task?->department !== $department) {
            throw ValidationException::withMessages(['department' => __('messages.task_department')]);
        }

        $isOwn = $task === null ? ! $isManager : $task->isOwnedBy($member);

        return [
            ...$request->validate([
                ...WorkFields::rules($member, $department, TaskStatus::class, $isOwn || $request->integer('owner_member_id') === $member->id),
                'acquire' => ['prohibited'],
                'title' => [$task === null ? 'required' : 'sometimes', 'string', 'max:100'],
                'department' => ['nullable', Rule::enum(Department::class)],
            ]),
            ...($task === null && ! $isManager ? ['owner_member_id' => $member->id] : []),
        ];
    }
}
