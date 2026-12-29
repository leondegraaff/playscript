<?php

namespace App\Support;

use App\Enums\Language;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/**
 * Events in words, for messages.
 */
class EventText
{
    /** 'dinsdag 10 november' */
    public static function day(string $date): string
    {
        return self::date($date, Language::current()->dayFormat());
    }

    /** '10 november' */
    public static function dayOnly(string $date): string
    {
        return self::date($date, trim(Str::after(Language::current()->dayFormat(), 'dddd'), ', '));
    }

    /** 'di 10 nov' */
    public static function shortDay(string $date): string
    {
        return str_replace('.', '', self::date($date, 'ddd')).' '.self::date($date, Language::current() === Language::German ? 'D.' : 'D').' '.str_replace('.', '', self::date($date, 'MMM'));
    }

    /** 'Dinsdag 10 november, 19:30' */
    public static function moment(string $date, string $time): string
    {
        return Str::ucfirst(self::day($date)).", {$time}";
    }

    /** 'Repetitie · Scène 4 en 1', or only 'Passen' without a name. */
    public static function what(Event $event): string
    {
        return implode(' · ', array_unique([(string) __("planning.kind.{$event->kind->value}"), $event->label()]));
    }

    private static function date(string $date, string $format): string
    {
        return CarbonImmutable::parse($date)->settings(['locale' => app()->getLocale()])->isoFormat($format);
    }
}
