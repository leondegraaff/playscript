<?php

namespace App\Actions;

use App\Enums\RecordingStatus;
use App\Jobs\MakeVoiceClips;
use App\Jobs\SendRejections;
use App\Models\ProductionMember;
use App\Models\Recording;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * The director rejects a recording with a note, or takes it after all.
 */
class ReviewRecording
{
    /**
     * @param  string|null  $note  why it is rejected; null when it is good
     *
     * @throws ValidationException when the player or a revision was first
     */
    public function handle(Recording $recording, ProductionMember $reviewer, string $tag, ?string $note): void
    {
        DB::transaction(function () use ($recording, $reviewer, $tag, $note): void {
            $reviewer->production->lock();
            $recording = Recording::query()->with('productionMember', 'block')->find($recording->id);

            if ($recording === null || $recording->tag() !== $tag
                || ! in_array($recording->status, [RecordingStatus::Ok, RecordingStatus::Rejected], true)) {
                throw ValidationException::withMessages(['tag' => __('messages.recording_replaced')]);
            }

            $isNews = $note !== null && $recording->status === RecordingStatus::Ok;
            $recording->update([
                'status' => $note === null ? RecordingStatus::Ok : RecordingStatus::Rejected,
                'director_note' => $note,
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => $now = CarbonImmutable::now()->startOfSecond(),
            ]);

            if ($isNews && $recording->production_member_id !== $reviewer->id) {
                SendRejections::dispatch($recording->productionMember, $now);
            }

            // From now on the computer says it.
            if ($isNews && $recording->block !== null) {
                MakeVoiceClips::forScenes($recording->block->scene_id);
            }
        });
    }
}
