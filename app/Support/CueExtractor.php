<?php

namespace App\Support;

/**
 * The words before a line: the last sentence, twelve words at most.
 */
class CueExtractor
{
    private const WORDS = 12;

    public static function of(string $text): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', $text));
        $sentences = preg_split('/(?<=[.!?…])\s+(?=[^\s])/u', $text) ?: [$text];
        $sentence = (string) end($sentences);
        $words = explode(' ', $sentence);
        $cue = implode(' ', array_slice($words, -self::WORDS));

        return $cue === $text ? $cue : "… {$cue}";
    }
}
