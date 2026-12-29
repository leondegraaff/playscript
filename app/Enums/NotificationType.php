<?php

namespace App\Enums;

/**
 * The table 'Meldingen' in docs/fase-2-specificatie.md.
 */
enum NotificationType: string
{
    case SchedulePublished = 'schedule_published';
    case ScheduleChanged = 'schedule_changed';
    case Reminder = 'reminder';
    case ScriptUpdated = 'script_updated';
    case CommentReply = 'comment_reply';
    case RecordingRejected = 'recording_rejected';
    /** After a revision, and when the director reminds. */
    case RecordAgain = 'record_again';
    case Cancellation = 'cancellation';
    case MakeupReleased = 'makeup_released';
    case WorkAssigned = 'work_assigned';
    case WorkDue = 'work_due';
    case Admitted = 'admitted';
    case CastingChanged = 'casting_changed';
    case CleanupShared = 'cleanup_shared';

    /** Whether someone who never chose gets it this way. */
    public function default(NotificationChannel $channel): bool
    {
        return match ($this) {
            self::SchedulePublished, self::ScheduleChanged, self::Cancellation, self::RecordingRejected, self::RecordAgain, self::MakeupReleased, self::WorkAssigned, self::WorkDue, self::Admitted, self::CastingChanged, self::CleanupShared => true,
            self::Reminder => $channel === NotificationChannel::Push,
            self::ScriptUpdated => $channel === NotificationChannel::Email,
            self::CommentReply => false,
        };
    }
}
