<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Enums\RecordingStatus;
use App\Models\ProductionMember;
use App\Models\Revision;
use App\Models\Scene;
use App\Support\NoticeText;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;

/**
 * One message after a revision, however many lines have to be done again. It
 * also says that the script was updated.
 */
class RecordAgain extends Notice
{
    public function __construct(ProductionMember $member, public Revision $revision)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::RecordAgain;
    }

    public function text(): ?NoticeText
    {
        $todo = RecordingTodo::of($this->member);
        $count = fn (?Scene $scene = null): int => count(array_filter($todo->lines($scene), fn (RecordingLine $line) => $line->recording?->status === RecordingStatus::Stale
            && $line->block->changed_in_revision === $this->revision->number));

        // Recorded again already, or the part went to someone else.
        if ($count() === 0) {
            return null;
        }

        return new NoticeText(
            trans_choice('mail.notice.record_again', $count()),
            [
                ...array_values($todo->scenes()
                    ->filter(fn (Scene $scene) => $count($scene) > 0)
                    ->map(fn (Scene $scene) => [
                        'title' => __('print.scene', ['number' => $scene->number])." · {$scene->title}",
                        'lines' => [trans_choice('mail.notice.lines', $count($scene))],
                    ])->all()),
                [
                    'title' => (string) __('print.revision', ['number' => $this->revision->number]),
                    'lines' => [$this->revision->summary, $this->revision->author],
                ],
            ],
            __('mail.notice.to_recording'),
            route('productions.recording.index', $this->member->production),
        );
    }
}
