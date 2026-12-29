<?php

namespace App\Enums;

/** Who does a job of the cleaning up. */
enum CleanupAudience: string
{
    /** Those who are named. */
    case Members = 'members';
    case Everyone = 'everyone';
    /** Whoever is still there at the end. */
    case Last = 'last';
}
