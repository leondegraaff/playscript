<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Scene;

/**
 * The marks live in the text; this keeps the table to search them by.
 */
class AnnotationIndex
{
    /**
     * @param  array<int, string>|null  $uids  the blocks that changed; null for the whole scene
     */
    public static function rebuild(Scene $scene, ?array $uids = null): void
    {
        $subjects = Subjects::of($scene->production);
        $rows = [];
        $now = now();

        foreach (array_chunk($uids ?? $scene->blocks()->pluck('uid')->all(), 500) as $chunk) {
            $blocks = Block::query()->where('scene_id', $scene->id)->whereIn('uid', $chunk)->orderBy('position')->get(['id', 'content']);
            Annotation::query()->whereIn('block_id', $blocks->pluck('id'))->delete();

            foreach ($blocks as $block) {
                foreach (BlockContent::annotations($block->content) as $mark) {
                    $subjectType = AnnotationType::from($mark['kind'])->subjectType();
                    // Pasted from another production, a mark may point at nothing here.
                    $known = array_values(array_filter($mark['subjects'], fn (int $id) => $subjects->name($subjectType, $id) !== null));
                    $data = array_filter(['direction' => $mark['direction'], 'note' => $mark['note']], fn (?string $value) => $value !== null);

                    foreach ($known === [] ? [null] : $known as $subject) {
                        $rows[] = [
                            'block_id' => $block->id,
                            'mark_id' => $mark['id'],
                            'type' => $mark['kind'],
                            'text' => $mark['text'],
                            'subject_type' => $subject === null ? null : $subjectType,
                            'subject_id' => $subject,
                            'data' => $data === [] ? null : json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }
                }
            }
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            Annotation::query()->insert($chunk);
        }
    }
}
