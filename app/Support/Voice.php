<?php

namespace App\Support;

use App\Enums\VoiceSource;
use App\Models\Recording;
use App\Models\TtsClip;

/**
 * What a line sounds like.
 */
readonly class Voice
{
    /**
     * @param  string|null  $awaited  the player whose recording of the old text no longer counts
     */
    private function __construct(
        public VoiceSource $source,
        public ?Recording $recording = null,
        public ?TtsClip $clip = null,
        public ?string $awaited = null,
    ) {}

    public static function recording(Recording $recording): self
    {
        return new self(VoiceSource::Recording, $recording);
    }

    public static function computer(?TtsClip $clip, ?string $awaited = null): self
    {
        return new self($clip === null ? VoiceSource::Browser : VoiceSource::Server, clip: $clip, awaited: $awaited);
    }
}
