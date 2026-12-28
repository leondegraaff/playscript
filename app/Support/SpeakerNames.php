<?php

namespace App\Support;

use App\Models\Character;
use App\Models\Production;
use Illuminate\Support\Str;

/**
 * Names and aliases share one namespace per production: a line that starts
 * with 'Cas:' must lead to one character.
 */
class SpeakerNames
{
    /**
     * The form in which names are compared. Keep equal to speakerKey() in
     * resources/js/editor/speakers.ts.
     */
    public static function key(string $name): string
    {
        return Str::lower(Str::squish($name));
    }

    /**
     * @return array<string, Character> the character per name and alias
     */
    public static function of(Production $production): array
    {
        $names = [];

        foreach ($production->characters()->with('aliases')->get() as $character) {
            $names[self::key($character->name)] = $character;

            foreach ($character->aliases as $alias) {
                $names[self::key($alias->alias)] = $character;
            }
        }

        return $names;
    }
}
