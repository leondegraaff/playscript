<?php

namespace App\Enums;

/** The three columns that every status of work falls into. */
enum StatusGroup: string
{
    case Todo = 'todo';
    case Doing = 'doing';
    case Done = 'done';
}
