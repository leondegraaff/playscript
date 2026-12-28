<?php

namespace App\Enums;

use App\Contracts\WorkStatus;

enum TaskStatus: string implements WorkStatus
{
    case Todo = 'todo';
    case Doing = 'doing';
    case Done = 'done';

    public function group(): StatusGroup
    {
        return StatusGroup::from($this->value);
    }
}
