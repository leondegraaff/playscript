<?php

namespace App\Enums;

enum Department: string
{
    case Tech = 'tech';
    case Set = 'set';
    case Props = 'props';
    case Band = 'band';
    case Wardrobe = 'wardrobe';

    /**
     * The only annotation types this department may place and edit.
     *
     * @return list<AnnotationType>
     */
    public function annotationTypes(): array
    {
        return match ($this) {
            self::Tech => [AnnotationType::Light, AnnotationType::Sound, AnnotationType::Music],
            self::Set => [AnnotationType::Set],
            self::Props => [AnnotationType::Prop],
            self::Band, self::Wardrobe => [],
        };
    }
}
