<?php

namespace App\Enums;

use App\Contracts\WorkStatus;

enum CueStatus: string implements WorkStatus
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Programmed = 'programmed';

    public function group(): StatusGroup
    {
        return match ($this) {
            self::Open => StatusGroup::Todo,
            self::InProgress => StatusGroup::Doing,
            self::Programmed => StatusGroup::Done,
        };
    }
}
