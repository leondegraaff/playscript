<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Models\Annotation;
use App\Models\Production;
use App\Models\Prop;
use App\Models\Revision;
use App\Models\RevisionBlock;
use App\Models\SetElement;
use Illuminate\Database\Eloquent\Builder;

/**
 * What was marked in the revision before and is not any more. It stays, with
 * its costs, until someone removes it or marks it again. What was added by
 * hand was never in the script and cannot fall out of it.
 */
class OrphanDetector
{
    public static function detect(Production $production, ?Revision $previous): void
    {
        self::restore($production);

        $was = $previous === null ? [] : self::markedIn($previous);

        foreach ([Prop::class => 'prop', SetElement::class => 'set_element'] as $model => $type) {
            foreach (array_chunk(array_keys($was[$type] ?? []), 500) as $ids) {
                $model::query()
                    ->where('production_id', $production->id)
                    ->whereKey($ids)
                    ->whereNull('orphaned_at')
                    ->whereDoesntHave('annotations')
                    // Scenery with a place in a scene is still on the stage.
                    ->when($model === SetElement::class, fn (Builder $query) => $query->whereDoesntHave('states'))
                    ->update(['orphaned_at' => now()]);
            }
        }
    }

    /** A mark that comes back, also with undo, brings the thing back. */
    public static function restore(Production $production): void
    {
        foreach ([Prop::class => 'prop', SetElement::class => 'set_element'] as $model => $type) {
            $ids = $model::query()->where('production_id', $production->id)->whereNotNull('orphaned_at')->pluck('id');

            if ($ids->isNotEmpty()) {
                $model::query()
                    ->whereKey(Annotation::query()->where('subject_type', $type)->whereIn('subject_id', $ids)->pluck('subject_id'))
                    ->update(['orphaned_at' => null]);
            }
        }
    }

    /**
     * @return array<string, array<int, true>> by type and id
     */
    private static function markedIn(Revision $revision): array
    {
        $found = [];

        foreach (RevisionBlock::query()->where('revision_id', $revision->id)->select('id', 'content')->lazyById(500) as $block) {
            foreach (BlockContent::annotations($block->content) as $mark) {
                foreach ($mark['subjects'] as $id) {
                    $found[AnnotationType::from($mark['kind'])->subjectType() ?? ''][$id] = true;
                }
            }
        }

        return $found;
    }
}
