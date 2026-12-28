<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Enums\RecordingGroup;
use App\Models\ProductionMember;
use App\Support\NoticeText;
use App\Support\RecordingLine;
use App\Support\RecordingTodo;
use Illuminate\Support\Str;

class RecordingRejected extends Notice
{
    /**
     * @param  list<int>  $recordingIds
     */
    public function __construct(ProductionMember $member, public array $recordingIds)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::RecordingRejected;
    }

    public function text(): ?NoticeText
    {
        $todo = RecordingTodo::of($this->member);
        $items = [];

        foreach ($todo->scenes() as $scene) {
            foreach ($todo->lines($scene) as $line) {
                if ($this->concerns($line)) {
                    $items[] = [
                        'title' => (string) __('print.scene', ['number' => $scene->number]),
                        // The first is also on a locked phone, the note is not.
                        'lines' => array_values(array_filter([Str::limit($line->text, 80), $line->recording?->director_note])),
                    ];
                }
            }
        }

        // Approved after all, or recorded again already.
        return $items === [] ? null : new NoticeText(
            trans_choice('mail.notice.recording_rejected', count($items)),
            $items,
            __('mail.notice.to_recording'),
            route('productions.recording.index', $this->member->production),
        );
    }

    private function concerns(RecordingLine $line): bool
    {
        return $line->group === RecordingGroup::Rejected && in_array($line->recording?->id, $this->recordingIds, true);
    }
}
