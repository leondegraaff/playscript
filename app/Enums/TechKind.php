<?php

namespace App\Enums;

/**
 * What is set before a scene starts. The LED strip is part of the light.
 */
enum TechKind: string
{
    case Light = 'light';
    case Music = 'music';
}
