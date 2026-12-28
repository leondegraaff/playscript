<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\Scene;
use App\Support\NoticeText;
use App\Support\RecordingTodo;

/**
 * Sent by the director to whoever still has lines to record.
 */
class RecordingReminder extends Notice
{
    public function type(): NotificationType
    {
        return NotificationType::RecordAgain;
    }

    public function text(): ?NoticeText
    {
        $todo = RecordingTodo::of($this->member);

        return $todo->open() === 0 ? null : new NoticeText(
            trans_choice('mail.notice.recording_reminder', $todo->open()),
            array_values($todo->scenes()
                ->filter(fn (Scene $scene) => $todo->open($scene) > 0)
                ->map(fn (Scene $scene) => [
                    'title' => __('print.scene', ['number' => $scene->number])." · {$scene->title}",
                    'lines' => [trans_choice('mail.notice.lines', $todo->open($scene))],
                ])->all()),
            __('mail.notice.to_recording'),
            route('productions.recording.index', $this->member->production),
        );
    }
}
