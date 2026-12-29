<?php

namespace App\Enums;

/** What a label is for: to stick on, to hang on clothing, or to say whose it is. */
enum LabelStyle: string
{
    case Item = 'item';
    case Tag = 'tag';
    case Owner = 'owner';
}
