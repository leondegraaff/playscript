<?php

namespace App\Enums;

enum BlockType: string
{
    case Free = 'free';
    case Dialogue = 'dialogue';
    case Direction = 'direction';
    case Heading = 'heading';
}
