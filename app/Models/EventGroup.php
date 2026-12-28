<?php

namespace App\Models;

use App\Casts\ClockTime;
use App\Enums\GroupType;
use App\Support\Group;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A group that is called, with its own time. Without one the event's start counts.
 *
 * @property int $id
 * @property int $event_id
 * @property GroupType $group_type
 * @property string|null $group_id
 * @property string|null $call_time
 * @property string|null $note
 */
#[Fillable(['group_type', 'group_id', 'call_time', 'note'])]
class EventGroup extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['group_type' => GroupType::class, 'call_time' => ClockTime::class];
    }

    public function group(): Group
    {
        return new Group($this->group_type, $this->group_id);
    }
}
