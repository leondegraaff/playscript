<?php

namespace App\Enums;

use App\Models\LookItem;
use App\Models\Prop;
use App\Models\SetElement;

/** What something in the inventory is. */
enum ItemKind: string
{
    case Prop = 'prop';
    case Set = 'set';
    case Clothing = 'clothing';
    case Equipment = 'equipment';
    case Other = 'other';

    public static function of(Prop|SetElement|LookItem $work): self
    {
        return match (true) {
            $work instanceof Prop => self::Prop,
            $work instanceof SetElement => self::Set,
            default => self::Clothing,
        };
    }
}
