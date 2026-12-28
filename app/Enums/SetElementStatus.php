<?php

namespace App\Enums;

use App\Contracts\WorkStatus;

enum SetElementStatus: string implements WorkStatus
{
    case Todo = 'todo';
    case Found = 'found';
    case InProgress = 'in_progress';
    case Ready = 'ready';

    public function group(): StatusGroup
    {
        return match ($this) {
            self::Todo => StatusGroup::Todo,
            self::Found, self::InProgress => StatusGroup::Doing,
            self::Ready => StatusGroup::Done,
        };
    }
}
