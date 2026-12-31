<?php

namespace App\Enums;

/**
 * What a character's dossier is made of, in the order of the page.
 */
enum DossierPart: string
{
    case Intro = 'intro';
    case Traits = 'traits';
    case Background = 'background';
    case Life = 'life';
    case Drive = 'drive';
    case Arc = 'arc';
    case Voice = 'voice';
    case Appearance = 'appearance';
    case Habits = 'habits';
    case Beliefs = 'beliefs';
    case Facts = 'facts';
    case Secret = 'secret';
    case Custom = 'custom';

    /** Only a heading of one's own can be there more than once. */
    public function isRepeatable(): bool
    {
        return $this === self::Custom;
    }

    public function canBeShared(): bool
    {
        return $this !== self::Secret;
    }

    public function order(): int
    {
        return (int) array_search($this, self::cases(), true);
    }
}
