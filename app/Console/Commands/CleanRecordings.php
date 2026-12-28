<?php

namespace App\Console\Commands;

use App\Models\MusicItem;
use App\Models\Recording;
use App\Models\TtsClip;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Clears what nobody can reach any more: recordings of lines that were cut
 * from the script, and files that nothing refers to, also of the voice of
 * the server and of the band.
 */
#[Signature('recordings:clean')]
#[Description('Delete recordings of lines that no longer exist, and loose files')]
class CleanRecordings extends Command
{
    public function handle(): int
    {
        Recording::query()->whereNull('block_id')->get()->each->delete();

        foreach (Storage::directories('productions') as $folder) {
            foreach ([...Storage::files("{$folder}/recordings"), ...Storage::files("{$folder}/voices"), ...Storage::files("{$folder}/music")] as $path) {
                // A new one may not be in the database yet.
                if (Storage::lastModified($path) < now()->subDay()->getTimestamp()
                    && ! Recording::query()->where('path', $path)->orWhere('raw_path', $path)->exists()
                    && ! TtsClip::query()->where('path', $path)->exists()
                    && ! MusicItem::query()->where('recording_path', $path)->orWhere('recording_raw_path', $path)->exists()) {
                    Storage::delete($path);
                }
            }
        }

        return self::SUCCESS;
    }
}
