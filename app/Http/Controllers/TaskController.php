<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Enums\TaskStatus;
use App\Models\Comment;
use App\Models\CustomRole;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Models\Task;
use App\Support\DepartmentCosts;
use App\Support\HelperOptions;
use App\Support\Premiere;
use App\Support\TaskBoard;
use App\Support\TaskLayout;
use App\Support\WorkFields;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cookie;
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
    private const VIEW = 'tasks_view';

    public function index(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);
        $board = new TaskBoard($production, $member);
        $department = Department::tryFrom($request->string('department')->toString());
        $isMine = $request->boolean('mine');
        $only = in_array($request->input('only'), ['late', 'unowned'], true) ? $request->input('only') : null;
        $group = $production->taskGroups()->find($request->integer('group'))?->id;
        $isList = $this->showsList($request);
        $linked = $production->tasks()->find($request->integer('open'));

        return Inertia::render('productions/departments/tasks', [
            // One of the two, whichever this device shows.
            'columns' => $isList ? null : $board->columns($department, $isMine, $only, $group),
            'list' => $isList ? $board->list($department, $isMine, $only, $group) : null,
            'counts' => $board->counts(),
            'costs' => (new DepartmentCosts($production))->seenBy($member),
            'departments' => $board->departments(),
            'filter' => ['department' => $department?->value, 'mine' => $isMine, 'only' => $only, 'group' => $group],
            ...TaskLayout::of($production),
            'premiere' => Premiere::date($production),
            'premiereChange' => $request->user()->can('arrangeWork', $production) ? Premiere::change($production) : null,
            // Also when the board does not show it.
            'linked' => $linked === null ? null : $board->card($linked),
            'members' => $production->memberOptions(),
            ...$this->toHelp($production, $member),
        ]);
    }

    public function mine(Request $request, Production $production): Response
    {
        $member = $this->member($request, $production);

        return Inertia::render('productions/tasks', [
            ...(new TaskBoard($production, $member))->mine(),
            ...TaskLayout::of($production),
            'members' => $production->memberOptions(),
            ...$this->toHelp($production, $member),
        ]);
    }

    /**
     * For a department, or for oneself.
     */
    public function store(Request $request, Production $production): RedirectResponse
    {
        $member = $this->member($request, $production);
        $data = $this->validated($request, $member, null);
        DB::transaction(function () use ($request, $production, $member, $data): void {
            $task = $production->tasks()->create([...Arr::except($data, 'helpers'), 'created_by' => $member->id]);
            $this->saveHelpers($request, $task, $data);
        });

        return back();
    }

    public function update(Request $request, Production $production, Task $task): RedirectResponse
    {
        $data = $this->validated($request, $this->member($request, $production), $task);
        DB::transaction(function () use ($request, $task, $data): void {
            $task->update(Arr::except($data, 'helpers'));
            $this->saveHelpers($request, $task, $data);
        });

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

    /** The board or the list, as this device last chose. */
    private function showsList(Request $request): bool
    {
        $view = $request->input('view');

        if (in_array($view, ['board', 'list'], true)) {
            Cookie::queue(Cookie::forever(self::VIEW, $view));

            return $view === 'list';
        }

        return $request->cookie(self::VIEW) === 'list';
    }

    /**
     * Who to choose from, for whoever may.
     *
     * @return array{helperOptions: list<array<string, mixed>>, customRoles: Collection<int, CustomRole>}
     */
    private function toHelp(Production $production, ProductionMember $member): array
    {
        $isManager = collect([null, ...Department::cases()])->contains($member->canManageWork(...));

        return [
            'helperOptions' => $isManager ? HelperOptions::for($production, $member) : [],
            'customRoles' => $isManager ? $production->customRoles()->get(['id', 'name']) : new Collection,
        ];
    }

    /**
     * The form sends an empty one along, so that it can take the last away.
     *
     * @param  array<string, mixed>  $data
     */
    private function saveHelpers(Request $request, Task $task, array $data): void
    {
        if ($request->has('helpers') || $task->wasChanged('owner_member_id')) {
            $task->setHelpers(array_map(intval(...), array_values(array_filter($data['helpers'] ?? $task->helperIds()))));
        }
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
        // A group is of the whole production.
        $department = $request->filled('task_group_id') ? null : $department;
        $isManager = $member->canManageWork($department);

        if (! $isManager && $task?->department !== $department) {
            throw ValidationException::withMessages(['department' => __('messages.task_department')]);
        }

        $isOwn = $task === null ? ! $isManager : $task->isOwnedBy($member);

        return [
            ...$request->validate([
                ...WorkFields::rules($member, $department, TaskStatus::class, $isOwn || $request->integer('owner_member_id') === $member->id),
                'acquire' => ['prohibited'],
                'helpers' => $isManager ? ['array'] : ['prohibited'],
                'helpers.*' => ['nullable', 'integer', Rule::exists('production_members', 'id')->where('production_id', $member->production_id)],
                'title' => [$task === null ? 'required' : 'sometimes', 'string', 'max:100'],
                'department' => ['nullable', Rule::enum(Department::class)],
                'instructions' => ['nullable', 'string', 'max:2000'],
                'task_period_id' => ['nullable', 'integer', Rule::exists('task_periods', 'id')->where('production_id', $member->production_id)],
                // Whoever does not divide the work leaves it where it is.
                'task_group_id' => ['nullable', 'integer', $member->canPlan()
                    ? Rule::exists('task_groups', 'id')->where('production_id', $member->production_id)
                    : Rule::in(array_filter([$task?->task_group_id]))],
            ]),
            ...($task === null && ! $isManager ? ['owner_member_id' => $member->id] : []),
        ];
    }
}
