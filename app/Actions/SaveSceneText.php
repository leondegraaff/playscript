<?php

namespace App\Actions;

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Models\Block;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Scene;
use App\Support\AnnotationIndex;
use App\Support\BlockContent;
use App\Support\CueSync;
use App\Support\OrphanDetector;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Writes paragraphs one by one, so that people in the same scene do not
 * overwrite each other. A change is refused when someone else is working in
 * the paragraph, or changed it after this editor last saw it. The editor then
 * keeps the refused words as a paragraph of their own.
 */
class SaveSceneText
{
    private const GAP = 1000;

    /**
     * @param  list<array<string, mixed>>  $upserts
     * @param  list<array<string, mixed>>  $places
     * @param  list<array<string, mixed>>  $deletes
     * @param  list<AnnotationType>|null  $kinds  the only marks this member may change; null for the whole text
     * @return list<string> the refused blocks
     */
    public function handle(Scene $scene, ProductionMember $member, string $client, array $upserts, array $places, array $deletes, ?array $kinds = null): array
    {
        if ($kinds !== null && ($places !== [] || $deletes !== [])) {
            throw new AuthorizationException;
        }

        $upserts = array_map(fn (array $row) => [...$row, 'content' => BlockContent::clean($row['content'])], $upserts);

        $refused = DB::transaction(function () use ($scene, $member, $client, $upserts, $places, $deletes, $kinds): array {
            $scene = Scene::query()->whereKey($scene->id)->lockForUpdate()->sole();
            $version = $scene->text_version + 1;

            $blocks = Block::query()
                ->where('scene_id', $scene->id)
                ->orderBy('position')
                ->orderBy('id')
                ->get(['id', 'uid', 'position', 'version', 'last_client', 'locked_by', 'locked_at'])
                ->keyBy('uid');

            $refused = [];
            $new = [];
            $characters = $scene->production->characters()->pluck('id')->flip();
            $generations = $scene->production->generations()->pluck('id')->flip();
            $parts = $scene->parts()->pluck('id')->flip();

            foreach ($upserts as $row) {
                $values = $this->values($row, $characters->all(), $generations->all(), $parts->all());
                $block = $blocks->get($row['uid']);

                if ($block === null) {
                    $this->authorize($kinds === null);
                    $new[$row['uid']] = $values;
                } elseif ($this->isRefused($block, $member, $client, $row['base'], $values)) {
                    $refused[] = $row['uid'];
                } else {
                    $current = Block::query()->whereKey($block->id)->sole();
                    $this->authorize($kinds === null || $this->onlyMarks($current, $values, $kinds));
                    $current->update([...$values, 'version' => $version, 'last_client' => $client]);
                }
            }

            foreach ($deletes as $row) {
                $block = $blocks->get($row['uid']);

                if ($block === null) {
                    continue;
                }

                if ($this->isRefused($block, $member, $client, $row['base'])) {
                    $refused[] = $row['uid'];
                } else {
                    Block::query()->whereKey($block->id)->delete();
                    $blocks->forget($row['uid']);
                }
            }

            $this->arrange($scene, $blocks, $new, $places, $version, $client);
            AnnotationIndex::rebuild($scene, array_diff(array_column($upserts, 'uid'), $refused));

            OrphanDetector::restore($scene->production);

            $scene->text_version = $version;
            $scene->save();

            return $refused;
        });

        // Apart, because it locks the production and this locks a scene.
        CueSync::sync($scene->production);

        return $refused;
    }

    private function authorize(bool $isAllowed): void
    {
        if (! $isAllowed) {
            throw new AuthorizationException;
        }
    }

    /**
     * Whether the words, and everything else, stay as they are.
     *
     * @param  array<string, mixed>  $values
     * @param  list<AnnotationType>  $kinds
     */
    private function onlyMarks(Block $block, array $values, array $kinds): bool
    {
        $before = BlockContent::without($block->content, $kinds);

        return $before === BlockContent::without($values['content'], $kinds)
            && ! (clone $block)->fill([...$values, 'content' => $block->content])->isDirty(['type', 'character_id', 'generation_id', 'speaker', 'is_literal', 'minor_change', 'scene_part_id']);
    }

    /**
     * @param  array<string, mixed>|null  $values
     */
    private function isRefused(Block $block, ProductionMember $member, string $client, ?int $base, ?array $values = null): bool
    {
        if ($block->isLockedForOthersThan($member)) {
            return true;
        }

        // After a lost answer an editor sends a change again, on an old base.
        if ($block->version === $base || $block->last_client === $client) {
            return false;
        }

        if ($values === null) {
            return true;
        }

        $current = Block::query()->whereKey($block->id)->sole();

        return BlockContent::ordered($current->content) !== BlockContent::ordered($values['content'])
            || $current->fill([...$values, 'content' => $current->content])->isDirty();
    }

    /**
     * @param  array<string, mixed>  $row
     * @param  array<int, int>  $characters
     * @param  array<int, int>  $generations
     * @param  array<int, int>  $parts
     * @return array<string, mixed>
     */
    private function values(array $row, array $characters, array $generations, array $parts): array
    {
        $type = BlockType::from($row['type']);
        $isDialogue = $type === BlockType::Dialogue;
        $generation = $row['generation_id'] ?? null;

        return [
            'type' => $type,
            'character_id' => $isDialogue && isset($characters[$row['character_id']]) ? $row['character_id'] : null,
            'generation_id' => $isDialogue && isset($generations[$generation]) ? $generation : null,
            'speaker' => $isDialogue ? $row['speaker'] : null,
            'is_literal' => $row['literal'],
            'minor_change' => $row['minor'] ?? false,
            'scene_part_id' => isset($parts[$row['part_id']]) ? $row['part_id'] : null,
            'content' => $row['content'],
            'plain_text' => BlockContent::plainText($row['content']),
        ];
    }

    /**
     * Gives new and moved blocks a position between their neighbours. The
     * other blocks keep theirs, unless there is no room left.
     *
     * @param  Collection<string, Block>  $blocks
     * @param  array<string, array<string, mixed>>  $new
     * @param  list<array<string, mixed>>  $places
     */
    private function arrange(Scene $scene, Collection $blocks, array $new, array $places, int $version, string $client): void
    {
        /** @var list<string> $order */
        $order = $blocks->keys()->all();
        $loose = array_fill_keys(array_keys($new), true);

        foreach (array_keys($new) as $uid) {
            $order[] = (string) $uid;
        }

        foreach ($places as $place) {
            $from = array_search($place['uid'], $order, true);

            if ($from === false) {
                continue;
            }

            array_splice($order, $from, 1);
            array_splice($order, $this->index($order, $place, $from), 0, [$place['uid']]);
            $loose[$place['uid']] = true;
        }

        $positions = $this->positions($order, $loose, $blocks);

        foreach ($positions as $uid => $position) {
            if ($blocks->has($uid) && $blocks[$uid]->position !== $position) {
                Block::query()->whereKey($blocks[$uid]->id)->update(['position' => $position]);
            }
        }

        $now = now();
        $rows = [];

        foreach ($new as $uid => $values) {
            $rows[] = [
                ...$values,
                'type' => $values['type']->value,
                'content' => json_encode($values['content'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'scene_id' => $scene->id,
                'uid' => $uid,
                'position' => $positions[$uid],
                'version' => $version,
                'last_client' => $client,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach (array_chunk($rows, 50) as $chunk) {
            Block::query()->insert($chunk);
        }

        $this->restoreRecordings($scene, array_map(strval(...), array_keys($new)));
    }

    /**
     * A line that was cut and comes back with undo is still recorded.
     *
     * @param  list<string>  $uids
     */
    private function restoreRecordings(Scene $scene, array $uids): void
    {
        $recordings = $uids === [] ? collect() : Recording::query()
            ->whereNull('block_id')
            ->whereIn('block_uid', $uids)
            ->whereRelation('productionMember', 'production_id', $scene->production_id)
            ->get();

        foreach ($recordings as $recording) {
            $recording->update(['block_id' => Block::query()->where('scene_id', $scene->id)->where('uid', $recording->block_uid)->value('id')]);
        }
    }

    /**
     * @param  list<string>  $order
     * @param  array<string, mixed>  $place
     */
    private function index(array $order, array $place, int $fallback): int
    {
        if ($place['after'] === null) {
            return 0;
        }

        $after = array_search($place['after'], $order, true);

        if ($after !== false) {
            return $after + 1;
        }

        // Someone removed the block before it; the one behind it is next best.
        $before = array_search($place['before'], $order, true);

        return $before === false ? $fallback : $before;
    }

    /**
     * @param  list<string>  $order
     * @param  array<string, true>  $loose
     * @param  Collection<string, Block>  $blocks
     * @return array<string, int>
     */
    private function positions(array $order, array $loose, Collection $blocks): array
    {
        $positions = [];
        $previous = 0;
        $waiting = [];

        foreach ([...$order, null] as $uid) {
            if ($uid !== null && isset($loose[$uid])) {
                $waiting[] = $uid;

                continue;
            }

            $next = $uid === null ? $previous + (count($waiting) + 1) * self::GAP : $blocks[$uid]->position;
            $step = intdiv($next - $previous, count($waiting) + 1);

            if ($step < 1) {
                return array_map(fn (int $index) => ($index + 1) * self::GAP, array_flip($order));
            }

            foreach ($waiting as $index => $waitingUid) {
                $positions[$waitingUid] = $previous + ($index + 1) * $step;
            }

            if ($uid !== null) {
                $positions[$uid] = $next;
            }

            $previous = $next;
            $waiting = [];
        }

        return $positions;
    }
}
