<?php

namespace App\Support;

use App\Enums\RecordingStatus;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Revision;
use Illuminate\Support\Collection;

/**
 * After a revision the recording of a line that got other words is no longer
 * played. The words that were spoken decide: who already recorded the new text
 * keeps the recording, and so does who has the line only with another direction.
 */
class StaleMarker
{
    public static function mark(Revision $revision): void
    {
        $stale = Recording::query()
            ->whereIn('status', [RecordingStatus::Processing, RecordingStatus::Ok, RecordingStatus::Rejected])
            ->whereHas('block', fn ($blocks) => $blocks
                ->where('changed_in_revision', $revision->number)
                ->whereRelation('scene', 'production_id', $revision->production_id))
            ->with('block')
            ->get()
            ->filter(fn (Recording $recording) => $recording->block !== null
                && $recording->text_hash !== RecordingLine::hash(BlockContent::spoken($recording->block->content)));

        foreach (array_chunk($stale->modelKeys(), 500) as $ids) {
            Recording::query()->whereKey($ids)->update(['status' => RecordingStatus::Stale]);
        }
    }

    /**
     * The players with a recording that this revision made useless.
     *
     * @return Collection<int, ProductionMember>
     */
    public static function players(Revision $revision): Collection
    {
        return ProductionMember::query()
            ->where('production_id', $revision->production_id)
            ->whereHas('recordings', fn ($recordings) => $recordings
                ->where('status', RecordingStatus::Stale)
                ->whereRelation('block', 'changed_in_revision', $revision->number))
            ->with('user')
            ->get()
            ->toBase();
    }
}
