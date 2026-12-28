<?php

namespace App\Enums;

/**
 * Where a line of a player stands.
 */
enum RecordingGroup: string
{
    case Done = 'done';
    case Todo = 'todo';
    case Again = 'again';
    case Rejected = 'rejected';

    public static function of(?RecordingStatus $status): self
    {
        return match ($status) {
            null => self::Todo,
            RecordingStatus::Processing, RecordingStatus::Ok => self::Done,
            RecordingStatus::Failed, RecordingStatus::Stale => self::Again,
            RecordingStatus::Rejected => self::Rejected,
        };
    }
}
