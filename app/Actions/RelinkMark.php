<?php

namespace App\Actions;

use App\Models\Annotation;
use App\Models\Block;
use App\Models\ProductionMember;
use App\Models\Prop;
use App\Models\Scene;
use App\Models\SetElement;
use App\Support\AnnotationIndex;
use App\Support\OrphanDetector;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Lets a mark in the script point at something else. The words stay as they
 * are; an open editor gets the change like that of anyone else.
 */
class RelinkMark
{
    public function handle(ProductionMember $member, Annotation $mark, Prop|SetElement $subject): void
    {
        DB::transaction(function () use ($member, $mark, $subject): void {
            $scene = Scene::query()->whereKey($mark->block->scene_id)->lockForUpdate()->sole();
            $block = Block::query()->whereKey($mark->block_id)->sole();

            if ($block->isLockedForOthersThan($member)) {
                throw ValidationException::withMessages(['mark' => __('messages.mark_in_use')]);
            }

            $scene->text_version++;
            $scene->save();

            $block->update([
                'content' => array_map(fn (array $node) => ! isset($node['marks']) ? $node : [
                    ...$node,
                    'marks' => array_map(fn (array $each) => $each['type'] === 'annotation' && $each['attrs']['id'] === $mark->mark_id
                        ? [...$each, 'attrs' => [...$each['attrs'], 'subjects' => [$subject->id]]]
                        : $each, $node['marks']),
                ], $block->content),
                'version' => $scene->text_version,
                'last_client' => null,
            ]);

            AnnotationIndex::rebuild($scene, [$block->uid]);
            OrphanDetector::restore($scene->production);
        });
    }
}
