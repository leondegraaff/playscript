<?php

namespace App\Notifications;

use App\Contracts\Workable;
use App\Enums\StatusGroup;
use App\Models\ProductionMember;
use App\Support\DepartmentWork;
use App\Support\EventText;
use App\Support\NoticeText;
use App\Support\WorkLink;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * About work that someone has to do.
 */
abstract class OwnWork extends Notice
{
    /**
     * @param  list<string>  $keys  'prop:12'
     */
    public function __construct(ProductionMember $member, public array $keys)
    {
        parent::__construct($member);
    }

    abstract protected function subject(int $count): string;

    /**
     * What was done or given away since is left out.
     */
    public function text(): ?NoticeText
    {
        $production = $this->member->production;
        $work = DepartmentWork::of($production)
            ->filter(fn (Workable&Model $work) => in_array(WorkLink::key($work), $this->keys, true)
                && $work->isOwnedBy($this->member)
                && $work->statusGroup() !== StatusGroup::Done
                && ! $work->isOrphaned())
            ->sortBy(fn (Workable&Model $work) => $work->getAttribute('due_date') ?? '9999')
            ->values();
        $only = $work->count() === 1 ? $work->first() : null;

        return $work->isEmpty() ? null : new NoticeText(
            $this->subject($work->count()),
            $this->items($work),
            (string) __($only === null ? 'mail.notice.to_my_tasks' : 'mail.notice.to_task'),
            $only === null ? route('productions.tasks.mine', $production) : url(WorkLink::url($production, $only, $this->member)),
        );
    }

    /**
     * @param  Collection<int, Workable&Model>  $work
     * @return list<array{title: string, lines: list<string>}>
     */
    private function items(Collection $work): array
    {
        return array_values($work->map(fn (Workable&Model $work) => [
            'title' => $work->title(),
            'lines' => $work->getAttribute('due_date') === null ? [] : [
                (string) __($work->isLate() ? 'mail.notice.work_late' : 'mail.notice.work_due_on', ['date' => EventText::day((string) $work->getAttribute('due_date'))]),
            ],
        ])->all());
    }
}
