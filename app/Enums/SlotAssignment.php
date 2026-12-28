<?php

namespace App\Enums;

/** Who picks the times of a fitting. */
enum SlotAssignment: string
{
    case Self = 'self';
    case Director = 'director';
}
