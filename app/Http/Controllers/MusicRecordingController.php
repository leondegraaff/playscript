<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMusic;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Support\MusicPlace;
use App\Support\MusicPlaces;
use App\Support\SoundFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * The band and the director add recordings to the numbers.
 */
class MusicRecordingController extends Controller
{
    private const MAX_MEGABYTES = 50;

    public function index(Production $production): Response
    {
        return Inertia::render('productions/audio/music', [
            'maxMegabytes' => $this->maxMegabytes(),
            'items' => fn () => array_map(fn (MusicPlace $place) => [
                'id' => $place->item->id,
                'title' => $place->item->title,
                'place' => $place->scene === null ? null : ['at' => $place->at, 'number' => $place->scene->number],
                'plays' => $place->item->play_in_practice,
                'is_processing' => $place->item->recording_raw_path !== null,
                'has_failed' => $place->item->recording_failed,
                'recording' => $place->item->recording_path === null ? null : [
                    'tag' => $place->item->tag(),
                    'duration_ms' => $place->item->recording_duration_ms,
                    'by' => $place->item->uploader?->display_name,
                    'uploaded_at' => $place->item->recording_uploaded_at?->toIso8601String(),
                ],
            ], MusicPlaces::of($production)),
        ]);
    }

    public function store(Request $request, Production $production, MusicItem $musicItem): RedirectResponse
    {
        /** @var array{audio: UploadedFile} $data */
        $data = $request->validate([
            'audio' => ['required', 'file', 'max:'.$this->maxMegabytes() * 1024, 'mimetypes:audio/mpeg,audio/mp4,audio/x-m4a,video/mp4,audio/aac,audio/x-hx-aac-adts,audio/wav,audio/x-wav,audio/vnd.wave,audio/flac,audio/x-flac,audio/ogg,application/ogg,application/octet-stream'],
        ], ['audio.mimetypes' => __('messages.music_kind')]);
        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $raw = (string) $data['audio']->store("productions/{$production->id}/music");

        DB::transaction(function () use ($musicItem, $raw, $member): void {
            $item = MusicItem::query()->lockForUpdate()->findOrFail($musicItem->id);
            Recording::deleteFiles($item->recording_raw_path);
            $item->forceFill(['recording_raw_path' => $raw, 'recording_failed' => false])->save();
            ProcessMusic::dispatch($item->id, $raw, $member->id);
        });

        return back();
    }

    /** Whether it plays along when practising. */
    public function update(Request $request, Production $production, MusicItem $musicItem): RedirectResponse
    {
        $request->validate(['plays' => ['required', 'boolean']]);
        $musicItem->forceFill(['play_in_practice' => $request->boolean('plays')])->save();

        return back();
    }

    public function destroy(Production $production, MusicItem $musicItem): RedirectResponse
    {
        DB::transaction(function () use ($musicItem): void {
            $item = MusicItem::query()->lockForUpdate()->findOrFail($musicItem->id);
            Recording::deleteFiles($item->recording_raw_path, $item->recording_path);
            $item->forceFill([
                'recording_raw_path' => null,
                'recording_failed' => false,
                'recording_path' => null,
                'recording_duration_ms' => null,
                'recording_uploaded_by' => null,
                'recording_uploaded_at' => null,
            ])->save();
        });

        return back();
    }

    public function show(Production $production, MusicItem $musicItem): BinaryFileResponse
    {
        return SoundFile::response($musicItem->recording_path);
    }

    /** What the server takes, whatever the application would like. */
    private function maxMegabytes(): int
    {
        return (int) min(self::MAX_MEGABYTES, floor(UploadedFile::getMaxFilesize() / 1024 / 1024));
    }
}
