<?php

namespace App\Support;

use App\Models\Character;
use App\Models\Idea;
use App\Models\IdeaReply;
use App\Models\IdeaStack;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Support\Facades\DB;

/**
 * The board with ideas: what is on it, and where.
 */
class IdeaBoard
{
    /**
     * @return array{stacks: list<array<string, mixed>>, ideas: list<array<string, mixed>>, scenes: list<array<string, mixed>>, characters: list<array<string, mixed>>}
     */
    public static function toArray(Production $production, ProductionMember $member): array
    {
        $uses = IdeaUses::byIdea($production);

        return [
            'stacks' => array_values($production->ideaStacks()->get()->map(fn (IdeaStack $stack) => $stack->only('id', 'name'))->all()),
            'ideas' => array_values($production->ideas()->with(['creator', 'replies'])->get()->map(fn (Idea $idea) => [
                ...self::card($idea),
                'is_parked' => $idea->parked_at !== null,
                'can_remove' => $member->canRemoveIdea($idea),
                'uses' => $uses[$idea->id] ?? [],
                'replies' => array_values($idea->replies->map(fn (IdeaReply $reply) => [
                    ...$reply->only('id', 'author', 'body'),
                    'is_mine' => $reply->production_member_id === $member->id,
                    'can_remove' => $member->canRemoveReply($reply),
                ])->all()),
            ])->all()),
            // To hang an idea on.
            'scenes' => self::scenes($production),
            'characters' => array_values($production->characters()->get()->map(fn (Character $character) => $character->only('id', 'name'))->all()),
        ];
    }

    /**
     * For a large screen, where everybody in the room reads along: without
     * what was put aside, and without what one member may do.
     *
     * @return array{stacks: list<array<string, mixed>>, ideas: list<array<string, mixed>>}
     */
    public static function forScreen(Production $production): array
    {
        return [
            'stacks' => array_values($production->ideaStacks()->get()->map(fn (IdeaStack $stack) => $stack->only('id', 'name'))->all()),
            'ideas' => array_values($production->ideas()->whereNull('parked_at')->with(['creator', 'replies'])->get()->map(fn (Idea $idea) => [
                ...self::card($idea),
                'replies' => array_values($idea->replies->map(fn (IdeaReply $reply) => $reply->only('id', 'author', 'body'))->all()),
            ])->all()),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function card(Idea $idea): array
    {
        return [
            ...$idea->only('id', 'text', 'url'),
            'stack_id' => $idea->idea_stack_id,
            'photo' => Photos::tag($idea->photo_path),
            'author' => $idea->creator?->display_name,
        ];
    }

    /**
     * In the order of the evening.
     *
     * @return list<array<string, mixed>>
     */
    public static function scenes(Production $production): array
    {
        $scenes = $production->planScenes()->get(['id', 'number', 'title'])->keyBy('id');

        return array_values($production->planOrder()->where('item_type', 'scene')->pluck('item_id')
            ->map(fn (int $id) => $scenes[$id]->only('id', 'number', 'title'))
            ->all());
    }

    /**
     * A scene that is not going to be written, as one card among 'not now'.
     */
    public static function fromScene(Production $production, ProductionMember $member, Scene $scene): void
    {
        DB::transaction(function () use ($production, $member, $scene): void {
            $production->lock();
            self::add($production, $member, [
                'text' => implode("\n", array_filter([$scene->title, $scene->summary, $scene->setting], fn (?string $line) => filled($line))),
                'parked_at' => now(),
            ]);
            RunningOrder::remove($production, $scene);
            $scene->delete();
        });
    }

    /**
     * On top of the new ones.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function add(Production $production, ProductionMember $member, array $attributes): Idea
    {
        return $production->ideas()->create([
            ...$attributes,
            'created_by' => $member->id,
            'position' => (int) $production->ideas()->min('position') - 1,
        ]);
    }

    /**
     * To a stack, or among the new ones without a stack, or to 'not now'. In
     * front of another idea there, or at the end.
     */
    public static function move(Production $production, Idea $idea, ?int $stackId, bool $isParked, ?int $before): void
    {
        DB::transaction(function () use ($production, $idea, $stackId, $isParked, $before): void {
            $production->lock();
            $ids = array_values($production->ideas()
                ->whereKeyNot($idea->id)
                ->when($isParked, fn ($ideas) => $ideas->whereNotNull('parked_at'), fn ($ideas) => $ideas->whereNull('parked_at')->where('idea_stack_id', $stackId))
                ->pluck('id')
                ->all());
            $index = array_search($before, $ids, true);
            array_splice($ids, $index === false ? count($ids) : $index, 0, [$idea->id]);
            $idea->update([
                'idea_stack_id' => $isParked ? null : $stackId,
                'parked_at' => $isParked ? $idea->parked_at ?? now() : null,
            ]);
            self::arrange($ids);
        });
    }

    /**
     * What was in a stack goes to the new ones, behind those that are there.
     */
    public static function removeStack(Production $production, IdeaStack $stack): void
    {
        DB::transaction(function () use ($production, $stack): void {
            $production->lock();
            $new = $production->ideas()->whereNull('parked_at')->whereNull('idea_stack_id')->pluck('id')->all();
            $moved = $production->ideas()->where('idea_stack_id', $stack->id)->pluck('id')->all();
            $production->ideas()->where('idea_stack_id', $stack->id)->update(['idea_stack_id' => null]);
            self::arrange([...$new, ...$moved]);
            $stack->delete();
        });
    }

    /**
     * @param  array<int, int>  $ids
     */
    private static function arrange(array $ids): void
    {
        foreach ($ids as $position => $id) {
            Idea::query()->whereKey($id)->where('position', '<>', $position)->toBase()->update(['position' => $position]);
        }
    }
}
