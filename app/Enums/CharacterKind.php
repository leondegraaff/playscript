<?php

namespace App\Enums;

enum CharacterKind: string
{
    case Lead = 'lead';
    case Supporting = 'supporting';
    case Group = 'group';
}
