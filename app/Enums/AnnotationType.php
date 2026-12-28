<?php

namespace App\Enums;

enum AnnotationType: string
{
    case Entrance = 'entrance';
    case Prop = 'prop';
    case Set = 'set';
    case Light = 'light';
    case Sound = 'sound';
    case Music = 'music';
    case Question = 'question';

    /**
     * What a mark of this type points at, in the names of the morph map.
     */
    public function subjectType(): ?string
    {
        return match ($this) {
            self::Entrance => 'character',
            self::Prop => 'prop',
            self::Set => 'set_element',
            self::Music => 'music_item',
            default => null,
        };
    }
}
