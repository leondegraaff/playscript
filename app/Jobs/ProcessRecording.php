<?php

namespace App\Jobs;

use App\Enums\RecordingStatus;
use App\Models\Recording;
use App\Support\AudioProcessor;
use App\Support\UnusableAudio;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Meanwhile the player may record the line again or delete it. Then the
 * recording no longer has this file, and nothing of it is kept.
 */
class ProcessRecording implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public int $recordingId, public string $rawPath)
    {
        $this->afterCommit();
    }

    public function handle(AudioProcessor $processor): void
    {
        $recording = Recording::query()->whereKey($this->recordingId)->where('raw_path', $this->rawPath)->first();

        if ($recording === null) {
            Storage::delete($this->rawPath);

            return;
        }

        try {
            $result = $processor->process((string) Storage::get($this->rawPath));
        } catch (UnusableAudio $error) {
            $this->failed($error);

            return;
        }

        $path = dirname($this->rawPath).'/'.Str::random(40).'.m4a';
        Storage::put($path, $result['audio']);

        $isCurrent = $this->finish(RecordingStatus::Ok, ['path' => $path, 'duration_ms' => $result['duration_ms']]);

        if (! $isCurrent) {
            Storage::delete($path);
        }
    }

    public function failed(?\Throwable $error): void
    {
        $this->finish(RecordingStatus::Failed);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function finish(RecordingStatus $status, array $values = []): bool
    {
        $updated = DB::transaction(function () use ($status, $values): int {
            $recording = Recording::query()->whereKey($this->recordingId)->where('raw_path', $this->rawPath);
            // A revision may have made it stale while it waited.
            (clone $recording)->where('status', RecordingStatus::Processing)->update(['status' => $status]);

            return $recording->update([...$values, 'raw_path' => null]);
        });
        Storage::delete($this->rawPath);

        return $updated === 1;
    }
}
