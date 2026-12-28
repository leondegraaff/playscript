<?php

namespace App\Enums;

enum AttendeeResponse: string
{
    case None = 'none';
    case Coming = 'coming';
    case Cancelled = 'cancelled';
}
