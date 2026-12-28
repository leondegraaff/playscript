<?php

namespace App\Enums;

/** The size of part that someone would like. */
enum PartSize: string
{
    case Large = 'large';
    case Small = 'small';
    case Any = 'any';
}
