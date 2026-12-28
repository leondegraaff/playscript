<?php

namespace App\Enums;

/**
 * Only the exceptions are stored: maybe, no and partial. Yes and none follow
 * from whether someone has confirmed.
 */
enum AvailabilityStatus: string
{
    case Yes = 'yes';
    case Maybe = 'maybe';
    case No = 'no';
    case Partial = 'partial';
    case None = 'none';
}
