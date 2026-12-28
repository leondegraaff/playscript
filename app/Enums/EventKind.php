<?php

namespace App\Enums;

enum EventKind: string
{
    case Rehearsal = 'rehearsal';
    case RunThrough = 'run_through';
    case DressRehearsal = 'dress_rehearsal';
    case Performance = 'performance';
    case BuildDay = 'build_day';
    case Fitting = 'fitting';

    /** The whole play: everyone is called by group. */
    public function isWholePlay(): bool
    {
        return in_array($this, [self::RunThrough, self::DressRehearsal, self::Performance], true);
    }

    /** People pick a place themselves; the groups only say who may. */
    public function isOpenToSignup(): bool
    {
        return $this === self::BuildDay || $this === self::Fitting;
    }
}
