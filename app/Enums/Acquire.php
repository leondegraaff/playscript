<?php

namespace App\Enums;

/** How something gets here. */
enum Acquire: string
{
    case Bring = 'bring';
    case Borrow = 'borrow';
    case Buy = 'buy';
    case Make = 'make';
}
