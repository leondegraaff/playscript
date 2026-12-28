<?php

namespace App\Actions;

use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Revision;
use App\Models\RevisionBlock;
use App\Models\Scene;
use App\Support\CueSync;
use App\Support\OrphanDetector;
use App\Support\ScriptLine;
use App\Support\ScriptText;
use App\Support\StaleMarker;
use Illuminate\Support\Facades\DB;

/**
 * Keeps a copy of the whole script, and notes at every line whether its words
 * changed since the revision before.
 */
class RecordRevision
{
    public function handle(Production $production, ProductionMember $member, string $summary): Revision
    {
        return DB::transaction(function () use ($production, $member, $summary): Revision {
            $production->lock();
            // Nobody saves text while the copy is made.
            Scene::query()->where('production_id', $production->id)->lockForUpdate()->get(['id']);

            $previous = $production->revisions()->first();
            $number = ($previous->number ?? 0) + 1;
            $before = $this->lines($previous === null ? null : ScriptText::ofRevision($previous));
            $script = ScriptText::current($production);
            $minor = Block::query()->whereRelation('scene', 'production_id', $production->id)->where('minor_change', true)->pluck('uid')->flip();

            $revision = $production->revisions()->create([
                'number' => $number,
                'summary' => $summary,
                'created_by' => $member->id,
                'author' => $member->display_name,
                'scenes' => array_map(fn ($scene) => [
                    'id' => $scene->id,
                    'number' => $scene->number,
                    'title' => $scene->title,
                    'setting' => $scene->setting,
                    'generations' => $scene->generations,
                    'parts' => $scene->parts,
                ], $script->scenes),
            ]);

            foreach ($script->scenes as $scene) {
                $rows = [];
                $changed = [];

                foreach ($scene->lines as $index => $line) {
                    $was = $before["{$scene->id}:{$line->uid}"] ?? null;
                    // A new line is never a small change.
                    $isChanged = $previous !== null && trim($line->text) !== ''
                        && ($was === null || (self::differs($was, $line) && ! $minor->has($line->uid)));

                    if ($isChanged) {
                        $changed[] = $line->uid;
                    }

                    $rows[] = [
                        'revision_id' => $revision->id,
                        'scene_id' => $scene->id,
                        'uid' => $line->uid,
                        'scene_part_id' => $line->partId,
                        'type' => $line->type->value,
                        'character_id' => $line->characterId,
                        'generation_id' => $line->generationId,
                        'speaker' => $line->speaker,
                        'content' => json_encode($line->content, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                        'plain_text' => $line->text,
                        'position' => $index,
                        'changed_in_revision' => $isChanged ? $number : $line->changed,
                    ];
                }

                foreach (array_chunk($rows, 50) as $chunk) {
                    RevisionBlock::query()->insert($chunk);
                }

                foreach (array_chunk($changed, 500) as $chunk) {
                    Block::query()->where('scene_id', $scene->id)->whereIn('uid', $chunk)->update(['changed_in_revision' => $number]);
                }

                $this->forgetMinor($scene->id);
            }

            StaleMarker::mark($revision);
            OrphanDetector::detect($production, $previous);
            CueSync::sync($production);

            return $revision;
        });
    }

    /**
     * Whether a player has to learn something else. A name that was unknown
     * and now has a character says the same, and so does a line that now has
     * a generation.
     */
    public static function differs(ScriptLine $was, ScriptLine $line): bool
    {
        return $was->text !== $line->text
            || $was->type !== $line->type
            || ($was->characterId !== null && $was->characterId !== $line->characterId)
            || ($was->generationId !== null && $line->generationId !== null && $was->generationId !== $line->generationId);
    }

    /**
     * 'Small change' is about the changes until now. Open editors hear of it.
     */
    private function forgetMinor(int $sceneId): void
    {
        $blocks = Block::query()->where('scene_id', $sceneId)->where('minor_change', true);

        if ($blocks->exists()) {
            Scene::query()->whereKey($sceneId)->increment('text_version');
            $blocks->update(['minor_change' => false, 'version' => Scene::query()->whereKey($sceneId)->value('text_version')]);
        }
    }

    /**
     * @return array<string, ScriptLine>
     */
    private function lines(?ScriptText $script): array
    {
        $lines = [];

        foreach ($script->scenes ?? [] as $scene) {
            foreach ($scene->lines as $line) {
                $lines["{$scene->id}:{$line->uid}"] = $line;
            }
        }

        return $lines;
    }
}
