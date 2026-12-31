<?php

namespace App\Enums;

/**
 * The table 'Weergaven en print' in docs/fase-1-specificatie.md.
 */
enum PrintDocument: string
{
    case Full = 'full';
    case Script = 'script';
    case Tech = 'tech';
    case Props = 'props';
    case PropsCompact = 'props-compact';
    case Changeovers = 'changeovers';
    case Cues = 'cues';
    case Lookbook = 'lookbook';
    case Wardrobe = 'wardrobe';
    case CostumeChanges = 'costume-changes';
    case Makeup = 'makeup';
    /** Only for the director until it is shared. */
    case Cleanup = 'cleanup';
    /** Only for whoever may collect something. */
    case InventoryCollect = 'inventory-collect';
    case InventoryReturn = 'inventory-return';
    /** Only for whoever writes. */
    case ScenePlan = 'scene-plan';
    /** What a player may know, unless whoever writes asks for more. */
    case Dossier = 'dossier';
}
