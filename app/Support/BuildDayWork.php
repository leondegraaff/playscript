<?php

namespace App\Support;

use App\Models\Production;
use App\Models\Prop;
use App\Models\SetElement;
use App\Models\Task;

/**
 * What a task of a build day can be about.
 */
class BuildDayWork
{
    /**
     * @return list<array{key: string, label: string, type: string}>
     */
    public static function options(Production $production): array
    {
        $option = fn (Prop|SetElement|Task $work, string $label) => ['key' => WorkLink::key($work), 'label' => $label, 'type' => $work->getMorphClass()];

        return [
            ...$production->setElements()->get()->map(fn (SetElement $element) => $option($element, $element->name)),
            ...$production->props()->orderBy('name')->get()->map(fn (Prop $prop) => $option($prop, $prop->name)),
            ...$production->tasks()->orderBy('title')->get()->map(fn (Task $task) => $option($task, $task->title)),
        ];
    }
}
