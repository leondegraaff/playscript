<?php

namespace App\Support;

/**
 * The colours of docs/design/tokens.css, for where css variables do not work.
 */
class Tokens
{
    /**
     * @return array<string, string> 'ink' => '#2D2B36'
     */
    public static function light(): array
    {
        $css = (string) file_get_contents(base_path('docs/design/tokens.css'));
        $block = substr($css, (int) strpos($css, ':root {'), (int) strpos($css, "\n}") - (int) strpos($css, ':root {'));
        preg_match_all('/--color-([a-z-]+):\s*(#[0-9a-f]{6})/i', $block, $matches);

        return array_combine($matches[1], $matches[2]);
    }
}
