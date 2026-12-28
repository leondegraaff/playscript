<?php

namespace App\Support;

/** '2:05' */
class Duration
{
    public static function label(int $seconds): string
    {
        return intdiv($seconds, 60).':'.str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }
}
