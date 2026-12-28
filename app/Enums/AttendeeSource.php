<?php

namespace App\Enums;

/**
 * How someone came to be on the list of an event.
 */
enum AttendeeSource: string
{
    case Scene = 'scene';
    case Group = 'group';
    case Signup = 'signup';
    case Slot = 'slot';
    case Manual = 'manual';

    /** These follow from the event itself and are worked out again on a change. */
    public function isDerived(): bool
    {
        return $this === self::Scene || $this === self::Group;
    }
}
