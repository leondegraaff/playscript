<?php

namespace App\Support;

use App\Contracts\Workable;
use App\Contracts\WorkStatus;
use App\Enums\CueStatus;
use App\Enums\LookItemStatus;
use App\Enums\PropStatus;
use App\Enums\SetElementStatus;
use App\Enums\TaskStatus;
use App\Models\Cue;
use App\Models\LookItem;
use App\Models\Production;
use App\Models\Prop;
use App\Models\SetElement;
use BackedEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * All work of a production, whatever table it is in. A new kind of work is
 * added here and then counts everywhere.
 */
class DepartmentWork
{
    /**
     * @return Collection<int, Workable&Model>
     */
    public static function of(Production $production): Collection
    {
        /** @var list<Workable&Model> $work */
        $work = [
            ...$production->props()->with('owner')->get(),
            ...$production->setElements()->with('owner')->get(),
            ...$production->lookItems()->with(['owner', 'look.casting.character', 'look.casting.generation'])->get(),
            ...$production->cues()->with(['owner', 'scene'])->get(),
            ...$production->tasks()->with(['owner', 'helpers', 'group', 'period', 'previousMembers'])->get(),
        ];

        return collect($work);
    }

    /**
     * Every status this kind of work can have, from nothing to done.
     *
     * @return list<WorkStatus&BackedEnum>
     */
    public static function statuses(Workable $work): array
    {
        return match (true) {
            $work instanceof Prop => PropStatus::cases(),
            $work instanceof SetElement => SetElementStatus::cases(),
            $work instanceof LookItem => LookItemStatus::cases(),
            $work instanceof Cue => CueStatus::cases(),
            default => TaskStatus::cases(),
        };
    }

    /**
     * One of them, by its name in the morph map.
     *
     * @return (Workable&Model)|null
     */
    public static function find(Production $production, string $type, int $id): ?Workable
    {
        return match ($type) {
            'prop' => $production->props()->find($id),
            'set_element' => $production->setElements()->find($id),
            'look_item' => $production->lookItems()->find($id),
            'cue' => $production->cues()->find($id),
            'task' => $production->tasks()->find($id),
            default => null,
        };
    }
}
