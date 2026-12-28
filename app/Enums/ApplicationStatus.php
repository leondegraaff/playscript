<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Open = 'open';
    case Admitted = 'admitted';
    case Declined = 'declined';
    case Withdrawn = 'withdrawn';
}
