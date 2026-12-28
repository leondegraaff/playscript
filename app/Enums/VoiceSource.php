<?php

namespace App\Enums;

enum VoiceSource: string
{
    case Recording = 'recording';
    /** The voice of the server. */
    case Server = 'server';
    /** The voice of the browser or the phone. */
    case Browser = 'browser';
}
