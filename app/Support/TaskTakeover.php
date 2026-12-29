<?php

namespace App\Support;

use App\Actions\AddTasks;
use App\Models\Comment;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Task;
use App\Models\TaskPeriod;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * The loose tasks of an earlier production, for a next one. It copies the
 * work and not the people: nobody is given anything.
 */
class TaskTakeover
{
    /** The days that all dates move. Null when a premiere is not known. */
    private readonly ?int $days;

    public function __construct(
        private readonly Production $source,
        private readonly Production $target,
        ?string $from,
        private readonly ?string $to,
    ) {
        $this->days = $from === null || $to === null ? null : Premiere::days($from, $to);
    }

    /**
     * Where this user is the director too, over or not.
     *
     * @return Collection<int, Production>
     */
    public static function sources(User $user, Production $target): Collection
    {
        return Production::query()
            ->whereKeyNot($target->id)
            ->whereHas('members', fn (Builder $query) => $query->where('user_id', $user->id))
            ->orderByDesc('id')
            ->get()
            ->filter(fn (Production $production) => $production->memberFor($user)?->canPlan() === true)
            ->values();
    }

    /**
     * To choose from, with what is not needed for sure left out.
     *
     * @return list<array<string, mixed>>
     */
    public function rows(): array
    {
        $tasks = $this->tasks()->get();
        $here = $this->target->tasks()->pluck('title')->map(TaskLayout::key(...))->flip();
        $remarks = Comment::query()->whereIn('task_id', $tasks->modelKeys())->pluck('task_id')->flip();

        return array_values($tasks->map(fn (Task $task) => [
            'id' => $task->id,
            'title' => $task->title,
            'department' => $task->department?->value,
            'task_group' => $task->group?->name,
            'period' => $task->period?->name,
            'old_date' => $task->due_date,
            'new_date' => $this->shift($task->due_date),
            'previous_owner' => $task->owner?->display_name,
            'is_known' => $here->has(TaskLayout::key($task->title)),
            'is_remark' => $remarks->has($task->id),
        ])->all());
    }

    /**
     * @param  list<int>  $ids
     */
    public function handle(ProductionMember $by, array $ids): int
    {
        return DB::transaction(function () use ($by, $ids): int {
            $this->target->lock();
            $tasks = $this->tasks()->whereKey($ids)->get();
            app(AddTasks::class)->handle(
                $this->target,
                $by,
                array_values($tasks->map(fn (Task $task) => [
                    'title' => $task->title,
                    'department' => $task->department,
                    'group' => $task->group?->name,
                    'period' => $task->period?->name,
                    'instructions' => $task->instructions,
                    'due_date' => $this->shift($task->due_date),
                    'previous_owner' => $task->owner?->display_name,
                    'previous_user_id' => $task->owner?->user_id,
                    'previous_note' => $task->note,
                ])->all()),
                array_values($this->source->taskPeriods()->get()->map(fn (TaskPeriod $period) => [
                    'name' => $period->name,
                    'start_date' => $this->shift($period->start_date),
                    'end_date' => $this->shift($period->end_date),
                ])->all()),
            );

            // From now on the deadlines are counted from here.
            if ($this->to !== null && $this->target->refresh()->premiere_on === null) {
                $this->target->forceFill(['premiere_on' => $this->to])->save();
            }

            return $tasks->count();
        });
    }

    private function shift(?string $date): ?string
    {
        return $this->days === null ? null : Premiere::shift($date, $this->days);
    }

    /**
     * @return HasMany<Task, Production>
     */
    private function tasks(): HasMany
    {
        return $this->source->tasks()->with(['owner', 'group', 'period']);
    }
}
