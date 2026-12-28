<?php

namespace App\Concerns;

use App\Models\Annotation;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Work that a mark in the script made.
 */
trait ComesFromScript
{
    /**
     * @return MorphMany<Annotation, $this>
     */
    public function annotations(): MorphMany
    {
        return $this->morphMany(Annotation::class, 'subject');
    }

    public function isOrphaned(): bool
    {
        return $this->orphaned_at !== null;
    }

    public function sceneLabel(): ?string
    {
        $numbers = $this->annotations
            ->loadMissing('block.scene')
            ->map(fn (Annotation $annotation) => $annotation->block->scene->number)
            ->filter(fn (?string $number) => $number !== null)
            ->unique()
            ->sort(strnatcmp(...))
            ->values();

        return $numbers->isEmpty()
            ? null
            : (string) __('messages.scenes', ['numbers' => $numbers->join(', ', ' '.__('messages.and').' ')]);
    }
}
