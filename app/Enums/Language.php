<?php

namespace App\Enums;

use Illuminate\Support\Str;

/**
 * What the tool speaks. A new one is a case here, a folder in lang/ and a
 * file in resources/js/lang/; tests/Feature/LanguageTest.php tells what is
 * missing.
 */
enum Language: string
{
    case Dutch = 'nl';
    case English = 'en';
    case German = 'de';
    case French = 'fr';
    case Spanish = 'es';
    case Italian = 'it';

    /** Of an installation, as long as nobody chose. */
    public static function standard(): self
    {
        return self::tryFrom((string) config('app.locale')) ?? self::Dutch;
    }

    public static function current(): self
    {
        return self::tryFrom(app()->getLocale()) ?? self::standard();
    }

    /**
     * Runs this in another language than that of the reader.
     *
     * @template T
     *
     * @param  callable(): T  $write
     * @return T
     */
    public function write(callable $write): mixed
    {
        $before = app()->getLocale();
        app()->setLocale($this->value);

        try {
            return $write();
        } finally {
            app()->setLocale($before);
        }
    }

    /** '2,5' or '2.5' */
    public function number(int|float|string $number): string
    {
        return $this === self::English ? (string) $number : str_replace('.', ',', (string) $number);
    }

    /** Halfway a sentence. A German noun keeps its capital. */
    public static function inText(string $text): string
    {
        return self::current() === self::German ? $text : Str::lcfirst($text);
    }

    /**
     * 'dinsdag 10 november', in the form of isoFormat().
     */
    public function dayFormat(): string
    {
        return match ($this) {
            self::Dutch, self::English, self::Italian => 'dddd D MMMM',
            self::German => 'dddd, D. MMMM',
            // 'lundi 1er mars'
            self::French => 'dddd Do MMMM',
            self::Spanish => 'dddd D [de] MMMM',
        };
    }

    /**
     * Whether someone wrote what the tool says here, in any language: it may
     * have been kept by a reader of another one.
     */
    public static function isText(string $written, string $key): bool
    {
        return array_any(self::cases(), fn (self $language) => Str::lower(trim($written)) === Str::lower((string) __($key, [], $language->value)));
    }
}
