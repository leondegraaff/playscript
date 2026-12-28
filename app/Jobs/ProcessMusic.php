<?php

namespace App\Jobs;

use App\Models\MusicItem;
use App\Models\Recording;
use App\Support\AudioProcessor;
use App\Support\UnusableAudio;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Meanwhile another file may be sent, or the recording removed. Then the
 * number no longer has this file, and nothing of it is kept.
 */
class ProcessMusic implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 180;

    public function __construct(public int $musicItemId, public string $rawPath, public int $memberId)
    {
        $this->afterCommit();
    }

    public function handle(AudioProcessor $processor): void
    {
        if (! $this->isCurrent()) {
            Storage::delete($this->rawPath);

            return;
        }

        try {
            $result = $processor->music(Storage::path($this->rawPath));
        } catch (UnusableAudio $error) {
            $this->failed($error);

            return;
        }

        $path = dirname($this->rawPath).'/'.Str::random(40).'.m4a';
        Storage::put($path, $result['audio']);

        $isDone = $this->finish([
            'recording_path' => $path,
            'recording_duration_ms' => $result['duration_ms'],
            'recording_uploaded_by' => DB::table('production_members')->where('id', $this->memberId)->value('id'),
            'recording_uploaded_at' => now(),
        ]);

        if (! $isDone) {
            Storage::delete($path);
        }
    }

    public function failed(?\Throwable $error): void
    {
        $this->finish(['recording_failed' => true]);
    }

    private function isCurrent(): bool
    {
        return MusicItem::query()->whereKey($this->musicItemId)->where('recording_raw_path', $this->rawPath)->exists();
    }

    /**
     * @param  array<string, mixed>  $values
     */
    private function finish(array $values): bool
    {
        $isDone = DB::transaction(function () use ($values): bool {
            $item = MusicItem::query()
                ->whereKey($this->musicItemId)
                ->where('recording_raw_path', $this->rawPath)
                ->lockForUpdate()
                ->first();

            if ($item === null) {
                return false;
            }

            if (isset($values['recording_path'])) {
                Recording::deleteFiles($item->recording_path);
            }

            return $item->forceFill([...$values, 'recording_raw_path' => null])->save();
        });
        Storage::delete($this->rawPath);

        return $isDone;
    }
}
