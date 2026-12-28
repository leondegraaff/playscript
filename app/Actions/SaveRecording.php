<?php

namespace App\Actions;

use App\Enums\RecordingStatus;
use App\Jobs\ProcessRecording;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Support\RecordingLine;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Takes the place of an earlier recording of the line, with its file.
 */
class SaveRecording
{
    public function handle(ProductionMember $member, RecordingLine $line, UploadedFile $file): Recording
    {
        $raw = (string) $file->store("productions/{$member->production_id}/recordings");

        return DB::transaction(function () use ($member, $line, $raw): Recording {
            $member->production->lock();
            $place = ['block_id' => $line->block->id, 'production_member_id' => $member->id];
            $old = Recording::query()->where($place)->first();
            $recording = Recording::query()->updateOrCreate($place, [
                'block_uid' => $line->block->uid,
                'status' => RecordingStatus::Processing,
                'raw_path' => $raw,
                'path' => null,
                'duration_ms' => null,
                'block_revision' => $line->block->changed_in_revision ?? 0,
                'text_hash' => RecordingLine::hash($line->text),
                'director_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ]);
            Recording::deleteFiles($old?->raw_path, $old?->path);
            ProcessRecording::dispatch($recording->id, $raw);

            return $recording;
        });
    }
}
