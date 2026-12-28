<?php

namespace App\Enums;

use App\Contracts\WorkStatus;

enum PropStatus: string implements WorkStatus
{
    case ToFind = 'to_find';
    case Found = 'found';
    case Ordered = 'ordered';
    case InProgress = 'in_progress';
    case Ready = 'ready';

    public function group(): StatusGroup
    {
        return match ($this) {
            self::ToFind => StatusGroup::Todo,
            self::Found, self::Ordered, self::InProgress => StatusGroup::Doing,
            self::Ready => StatusGroup::Done,
        };
    }
}
