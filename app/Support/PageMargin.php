<?php

namespace App\Support;

class PageMargin
{
    /**
     * Text in the margin of every page is written in the styles. There a name
     * must not be able to end the string, the rule or the style element.
     */
    public static function text(string $text): string
    {
        return '"'.preg_replace_callback(
            '/[^\p{L}\p{N} ·,.:-]/u',
            fn (array $match) => sprintf('\\%x ', mb_ord($match[0])),
            $text,
        ).'"';
    }
}
