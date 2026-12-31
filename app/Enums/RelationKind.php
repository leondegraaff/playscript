<?php

namespace App\Enums;

/**
 * What two characters are to each other. Each has its own line in the web:
 * resources/js/lib/relations.ts.
 */
enum RelationKind: string
{
    case Family = 'family';
    case Love = 'love';
    case Friendship = 'friendship';
    case Work = 'work';
    case Conflict = 'conflict';
    case Other = 'other';
}
