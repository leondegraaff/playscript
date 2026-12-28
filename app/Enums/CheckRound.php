<?php

namespace App\Enums;

/** Going past the props on the day of a performance. */
enum CheckRound: string
{
    case Preset = 'preset';
    case During = 'during';
    case Strike = 'strike';
}
