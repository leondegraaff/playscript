<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/**
 * Dates and times of the planning are those on the clock in the hall. They
 * are stored as they are written, apart from the moments the app keeps in UTC.
 */
class LocalClock
{
    public static function now(): CarbonImmutable
    {
        return CarbonImmutable::now(config('app.local_timezone'));
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    public static function hasPassed(string $date, string $time): bool
    {
        return self::now()->format('Y-m-d H:i') >= "{$date} {$time}";
    }
}
