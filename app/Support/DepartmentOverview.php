<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Enums\Department;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Revision;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * How the departments are doing, as far as a member may see it.
 */
class DepartmentOverview
{
    /** In the order of the tabs. */
    private const DEPARTMENTS = [Department::Wardrobe, Department::Set, Department::Props, Department::Tech];

    /** What each department shows of what comes first. */
    private const NEXT_SHOWN = 3;

    /** @var Collection<int, Workable&Model> */
    private readonly Collection $work;

    private readonly TaskBoard $board;

    public function __construct(private readonly Production $production, private readonly ProductionMember $member)
    {
        $this->work = DepartmentWork::of($production);
        $this->board = new TaskBoard($production, $member, $this->work);
    }

    /**
     * @return list<array{department: string, done: int, total: int}>
     */
    public function bars(): array
    {
        $progress = new DepartmentProgress($this->production, $this->work);

        return array_map(fn (Department $department) => ['department' => $department->value, ...$progress->of($department)], self::DEPARTMENTS);
    }

    /**
     * The bars with who leads the department, what it spent and what comes
     * first. Without the costs when this member may not know them.
     *
     * @return list<array<string, mixed>>
     */
    public function cards(): array
    {
        $costs = (new DepartmentCosts($this->production, $this->work))->seenBy($this->member)['departments'];
        $heads = $this->production->members()->where('is_department_head', true)->orderBy('display_name')->get();

        return array_map(fn (array $bar) => [
            ...$bar,
            'heads' => $heads->filter(fn (ProductionMember $head) => $head->department?->value === $bar['department'])->pluck('display_name')->join(', '),
            'cost_cents' => $costs[$bar['department']] ?? null,
            'next' => $this->board->next(Department::from($bar['department']), self::NEXT_SHOWN),
        ], $this->bars());
    }

    /**
     * Each with the place where it is solved.
     *
     * @return list<array<string, mixed>>
     */
    public function attention(): array
    {
        $counts = $this->board->counts();
        $revisions = $this->production->revisions()->get();
        $rows = [];

        foreach ($this->tight() as $change) {
            $rows[] = [
                'kind' => 'tight',
                'text' => "{$change['player']} · {$change['when']}",
                'seconds' => $change['seconds'],
                'url' => route('productions.costume-changes.index', $this->production, false),
            ];
        }

        foreach ($this->orphaned() as $work) {
            $rows[] = [
                'kind' => 'orphaned',
                'text' => $work->title(),
                // The list starts with the last one.
                'revision' => $revisions->first(fn (Revision $revision) => $revision->created_at <= $work->getAttribute('orphaned_at'))?->number,
                'url' => WorkLink::url($this->production, $work, $this->member),
            ];
        }

        foreach (['unowned', 'late'] as $kind) {
            if ($counts[$kind] > 0) {
                $rows[] = [
                    'kind' => $kind,
                    'count' => $counts[$kind],
                    'url' => route('productions.tasks.index', [$this->production, 'only' => $kind], false),
                ];
            }
        }

        return $rows;
    }

    /**
     * How much there is to solve; what is late and has no owner counts once.
     */
    public function attentionCount(): int
    {
        return count($this->tight()) + $this->orphaned()->count() + $this->board->counts()['attention'];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function tight(): array
    {
        return $this->member->canSeeLooks() ? (new CostumeChangeCalculator($this->production))->tight() : [];
    }

    /**
     * @return Collection<int, Workable&Model>
     */
    private function orphaned(): Collection
    {
        return $this->work->filter(fn (Workable $work) => $work->isOrphaned());
    }
}
