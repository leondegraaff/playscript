<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Enums\Department;
use App\Enums\StatusGroup;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * All work in three columns, read from the things themselves. What fell out
 * of the script is not work any more; it is on the page of its department.
 */
class TaskBoard
{
    /** Of what is done only the last ones are shown. */
    private const DONE_SHOWN = 20;

    /** @var Collection<int, Workable&Model> what this member may see */
    private readonly Collection $work;

    /**
     * @param  Collection<int, Workable&Model>|null  $work  all of it, when it was already read
     */
    public function __construct(private readonly Production $production, private readonly ProductionMember $member, ?Collection $work = null)
    {
        $this->work = ($work ?? DepartmentWork::of($production))
            ->filter(fn (Workable $work) => ! $work->isOrphaned() && $member->canSeeWork($work))
            ->values();
    }

    /**
     * @return array<string, array{total: int, cards: list<array<string, mixed>>}> by group
     */
    public function columns(?Department $department, bool $isMine, ?string $only = null): array
    {
        $chosen = $this->work->filter(fn (Workable $work) => ($department === null || $work->department() === $department)
            && (! $isMine || $work->isOwnedBy($this->member))
            && match ($only) {
                'late' => $work->isLate(),
                'unowned' => $this->isUnowned($work),
                default => true,
            });
        $columns = [];

        foreach (StatusGroup::cases() as $group) {
            $cards = $chosen->filter(fn (Workable $work) => $work->statusGroup() === $group);
            $columns[$group->value] = ['total' => $cards->count(), 'cards' => $this->cards($cards, $group)];
        }

        return $columns;
    }

    /**
     * What a department has to do first.
     *
     * @return list<array<string, mixed>>
     */
    public function next(Department $department, int $count): array
    {
        return array_slice($this->cards($this->work->filter(fn (Workable $work) => $work->department() === $department
            && $work->statusGroup() !== StatusGroup::Done), StatusGroup::Todo), 0, $count);
    }

    /**
     * What someone does: open work by its deadline, and what is done.
     *
     * @return array{open: list<array<string, mixed>>, done: list<array<string, mixed>>}
     */
    public function mine(): array
    {
        [$done, $open] = $this->work
            ->filter(fn (Workable $work) => $work->isOwnedBy($this->member))
            ->partition(fn (Workable $work) => $work->statusGroup() === StatusGroup::Done);

        return ['open' => $this->cards($open, StatusGroup::Todo), 'done' => $this->cards($done, StatusGroup::Done)];
    }

    /**
     * @return array{total: int, late: int, unowned: int, attention: int}
     */
    public function counts(): array
    {
        return [
            'total' => $this->work->count(),
            'late' => $this->work->filter(fn (Workable $work) => $work->isLate())->count(),
            'unowned' => $this->work->filter($this->isUnowned(...))->count(),
            'attention' => $this->work->filter(fn (Workable $work) => $work->isLate() || $this->isUnowned($work))->count(),
        ];
    }

    /**
     * Those with work, and always the four with a page of their own.
     *
     * @return list<string>
     */
    public function departments(): array
    {
        $isBandBusy = $this->work->contains(fn (Workable $work) => $work->department() === Department::Band);

        return array_column([Department::Wardrobe, Department::Set, Department::Props, Department::Tech, ...($isBandBusy ? [Department::Band] : [])], 'value');
    }

    /**
     * @return array<string, mixed>
     */
    public function card(Workable&Model $work): array
    {
        return [
            ...$work->toWork($this->member),
            'type' => $work->getMorphClass(),
            'title' => $work->title(),
            'department' => $work->department()?->value,
            'scenes' => $work->sceneLabel(),
            'url' => WorkLink::url($this->production, $work, $this->member),
        ];
    }

    /** What is done needs nobody any more. */
    private function isUnowned(Workable&Model $work): bool
    {
        return $work->getAttribute('owner_member_id') === null && $work->statusGroup() !== StatusGroup::Done;
    }

    /**
     * What is late is always the first, because its deadline is.
     *
     * @param  Collection<int, Workable&Model>  $work
     * @return list<array<string, mixed>>
     */
    private function cards(Collection $work, StatusGroup $group): array
    {
        $sorted = $group === StatusGroup::Done
            ? $work->sortByDesc(fn (Model $work) => (string) $work->getAttribute('updated_at'))->take(self::DONE_SHOWN)
            : $work->sort(fn (Workable&Model $a, Workable&Model $b) => ($a->getAttribute('due_date') ?? '9999') <=> ($b->getAttribute('due_date') ?? '9999')
                // L2 comes before L10.
                ?: strnatcasecmp($a->title(), $b->title()));

        return array_values($sorted->map($this->card(...))->all());
    }
}
