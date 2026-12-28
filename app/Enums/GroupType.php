<?php

namespace App\Enums;

/**
 * The table 'Groepen' in docs/fase-2-datamodel.md.
 */
enum GroupType: string
{
    case Everyone = 'everyone';
    case Cast = 'cast';
    case Generation = 'generation';
    case SupportingCast = 'supporting_cast';
    case Department = 'department';
    /** Whoever wants to play, also without a part. */
    case Players = 'players';
    case CustomRole = 'custom_role';
}
