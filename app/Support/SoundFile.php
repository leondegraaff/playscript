<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * A voice, for whoever may hear it.
 */
class SoundFile
{
    public static function response(?string $path): BinaryFileResponse
    {
        abort_if($path === null || ! Storage::exists($path), 404);

        // Not to be kept by the browser: after logging out it is gone.
        return response()->file(Storage::path($path), [
            'Content-Type' => 'audio/mp4',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
