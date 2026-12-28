<?php

namespace App\Enums;

enum RecordingStatus: string
{
    case Processing = 'processing';
    case Ok = 'ok';
    /** Nothing to be heard on it, or not to be read. */
    case Failed = 'failed';
    case Stale = 'stale';
    case Rejected = 'rejected';
}
