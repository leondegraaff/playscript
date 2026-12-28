<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Production;
use App\Models\Revision;
use App\Models\RevisionBlock;
use App\Models\Scene;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The script as something to read, whichever version it comes from.
 */
readonly class ScriptText
{
    /**
     * @param  list<ScriptScene>  $scenes  in running order
     */
    public function __construct(public array $scenes) {}

    public static function current(Production $production, ?int $sceneId = null): self
    {
        $names = $production->characters()->pluck('name', 'id');
        $letters = $production->generations()->pluck('letter', 'id');
        $scenes = Scene::inOrder($production)
            ->when($sceneId !== null, fn (Collection $scenes) => $scenes->where('id', $sceneId))
            ->load(['generations', 'parts']);

        return new self(array_values($scenes->map(fn (Scene $scene) => new ScriptScene(
            $scene->id,
            $scene->number,
            $scene->title,
            $scene->setting,
            array_values($scene->generations->map(fn ($generation) => $generation->only('id', 'letter', 'label'))->all()),
            array_values($scene->parts->map(fn ($part) => $part->only('id', 'title'))->all()),
            array_values($scene->blocks()->get()->map(fn (Block $block) => new ScriptLine(
                $block->uid,
                $block->type,
                $block->character_id,
                $block->type === BlockType::Dialogue
                    ? trim(($names->get($block->character_id) ?? $block->speaker).' '.$letters->get($block->generation_id))
                    : null,
                $block->scene_part_id,
                $block->content,
                $block->plain_text,
                $block->changed_in_revision,
                $block->generation_id,
            ))->all()),
        ))->all()));
    }

    public static function ofRevision(Revision $revision, ?int $sceneId = null): self
    {
        $lines = $revision->blocks()
            ->when($sceneId !== null, fn (Builder $blocks) => $blocks->where('scene_id', $sceneId))
            ->get()
            ->groupBy('scene_id');
        $scenes = array_filter($revision->scenes, fn (array $scene) => $sceneId === null || $scene['id'] === $sceneId);

        return new self(array_values(array_map(fn (array $scene) => new ScriptScene(
            $scene['id'],
            $scene['number'],
            $scene['title'],
            $scene['setting'],
            $scene['generations'],
            $scene['parts'],
            array_values(($lines->get($scene['id']) ?? collect())->map(fn (RevisionBlock $block) => new ScriptLine(
                $block->uid,
                $block->type,
                $block->character_id,
                $block->speaker,
                $block->scene_part_id,
                $block->content,
                $block->plain_text,
                $block->changed_in_revision,
                $block->generation_id,
            ))->all()),
        ), $scenes)));
    }

    /**
     * Whether a reader would notice no difference.
     */
    public function equals(self $other): bool
    {
        return $this->fingerprint() === $other->fingerprint();
    }

    /**
     * @return list<mixed>
     */
    private function fingerprint(): array
    {
        return array_map(fn (ScriptScene $scene) => [
            $scene->id, $scene->number, $scene->title, $scene->setting,
            array_map(
                fn (ScriptLine $line) => [$line->uid, $line->type, $line->characterId, $line->generationId, $line->text],
                array_values(array_filter($scene->lines, fn (ScriptLine $line) => trim($line->text) !== '')),
            ),
        ], $this->scenes);
    }
}
