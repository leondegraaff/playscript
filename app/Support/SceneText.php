<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Character;
use App\Models\Comment;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * What the editor needs to know about the text of a scene. Also the answer to
 * every save, so that everyone converges on the same text.
 */
class SceneText
{
    /**
     * @param  list<string>  $always  blocks to include even when they did not change
     * @return array<string, mixed>
     */
    public static function since(Scene $scene, ?ProductionMember $member, int $since, array $always = []): array
    {
        // Read first: a change made while reading is then sent again next time.
        $version = (int) Scene::query()->whereKey($scene->id)->value('text_version');

        $rows = Block::query()
            ->where('scene_id', $scene->id)
            ->orderBy('position')
            ->orderBy('id')
            ->get(['id', 'uid', 'version', 'locked_by', 'locked_at']);

        $changed = $rows->filter(fn (Block $block) => $block->version > $since || in_array($block->uid, $always, true));
        $locked = $rows->filter(fn (Block $block) => $block->isLocked() && $block->locked_by !== $member?->id);
        $locked->load('lockedBy');

        return [
            'version' => $version,
            'order' => $rows->pluck('uid')->all(),
            'blocks' => self::load($changed),
            'locks' => (object) $locked
                ->mapWithKeys(fn (Block $block) => [$block->uid => $block->lockedBy?->display_name])
                ->all(),
        ];
    }

    /**
     * Everyone a line can belong to, as far as this member may know, with the names that are recognized.
     *
     * @return list<array<string, mixed>>
     */
    public static function speakers(Production $production, ?ProductionMember $member): array
    {
        return array_values($production->charactersFor($member)
            ->with('aliases')
            ->get()
            ->map(fn (Character $character) => [
                'id' => $character->id,
                'name' => $character->name,
                'aliases' => $character->aliases->pluck('alias')->all(),
            ])
            ->all());
    }

    /**
     * The conversations, with their answers.
     *
     * @return list<array<string, mixed>>
     */
    public static function comments(Scene $scene): array
    {
        $entry = fn (Comment $comment) => [
            ...$comment->only('id', 'author', 'body'),
            'created_at' => $comment->created_at->toIso8601String(),
        ];

        return array_values($scene->comments()
            ->whereNull('parent_id')
            ->with('replies')
            ->orderBy('id')
            ->get()
            ->map(fn (Comment $comment) => [
                ...$entry($comment),
                ...$comment->only('block_uid', 'quote', 'quote_start', 'mark_id', 'task_id'),
                'department' => $comment->department?->value,
                'resolved' => $comment->resolved_at !== null,
                'replies' => array_values($comment->replies->map($entry)->all()),
            ])
            ->all());
    }

    /**
     * @param  Collection<int, Block>  $blocks
     * @return list<array<string, mixed>>
     */
    private static function load(Collection $blocks): array
    {
        return array_values($blocks
            ->pluck('id')
            ->chunk(500)
            ->flatMap(fn (Collection $ids) => Block::query()->whereIn('id', $ids)->get())
            ->map(fn (Block $block) => [
                'uid' => $block->uid,
                'version' => $block->version,
                'type' => $block->type->value,
                'character_id' => $block->type === BlockType::Dialogue ? $block->character_id : null,
                'generation_id' => $block->generation_id,
                'speaker' => $block->speaker,
                'literal' => $block->is_literal,
                'minor' => $block->minor_change,
                'part_id' => $block->scene_part_id,
                'content' => $block->content,
            ])
            ->all());
    }
}
