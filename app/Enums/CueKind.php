<?php

namespace App\Enums;

/** Light and sound count apart. */
enum CueKind: string
{
    case Light = 'light';
    case Sound = 'sound';

    /** 'L' or 'G' */
    public function letter(): string
    {
        return (string) __("messages.cue_letter.{$this->value}");
    }
}
