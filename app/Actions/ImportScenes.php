<?php

namespace App\Actions;

use App\Enums\SceneStatus;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\RunningOrderItem;
use App\Models\Scene;
use App\Support\RunningOrder;
use App\Support\SpeakerNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Puts a pasted script in scenes, all or nothing. A scene that is there but
 * still empty gets the text; text that is there is never touched.
 *
 * @phpstan-type PastedScene array{number: string, title: string|null, heading: string, blocks: list<array<string, mixed>>}
 */
class ImportScenes
{
    public function __construct(private readonly SaveSceneText $save) {}

    /**
     * @param  Scene  $current  the scene that was pasted in; the others come after it
     * @param  list<PastedScene>  $scenes
     */
    public function handle(Production $production, Scene $current, ProductionMember $member, string $client, array $scenes): void
    {
        DB::transaction(function () use ($production, $current, $member, $client, $scenes): void {
            $production->lock();
            $after = $this->row($production, $current);
            $taken = [$current->id];

            foreach ($scenes as $pasted) {
                // After a lost answer the same text comes again.
                if ($this->isThere($production, $pasted['blocks'])) {
                    continue;
                }

                $scene = $this->emptyScene($production, $pasted['number'], $taken);
                $blocks = $pasted['blocks'];

                if ($scene === null) {
                    $scene = $production->scenes()->create([
                        'number' => $pasted['number'],
                        'title' => $pasted['title'] ?? __('messages.scene_untitled', [], $production->language->value),
                        'status' => SceneStatus::Written,
                    ]);
                    $after = RunningOrder::insert($production, $scene, $after?->id);
                } else {
                    $after = $this->row($production, $scene) ?? $after;

                    // The scene keeps its own title, so the pasted one stays as text.
                    if ($pasted['title'] !== null && SpeakerNames::key($pasted['title']) !== SpeakerNames::key($scene->title)) {
                        array_unshift($blocks, $this->heading($pasted['heading']));
                    }
                }

                $taken[] = $scene->id;
                $this->save->handle($scene, $member, $client, array_map(fn (array $block) => [...$block, 'base' => null, 'part_id' => null], $blocks), [], []);
            }
        });
    }

    /**
     * @param  list<int>  $except
     */
    private function emptyScene(Production $production, string $number, array $except): ?Scene
    {
        return $production->scenes()
            ->whereNotIn('id', $except)
            ->whereDoesntHave('blocks', fn ($blocks) => $blocks->where('plain_text', '<>', ''))
            ->orderBy('id')
            ->get()
            ->first(fn (Scene $scene) => SpeakerNames::key($scene->number) === SpeakerNames::key($number));
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     */
    private function isThere(Production $production, array $blocks): bool
    {
        return $blocks !== [] && Block::query()
            ->where('uid', $blocks[0]['uid'])
            ->whereRelation('scene', 'production_id', $production->id)
            ->exists();
    }

    private function row(Production $production, Scene $scene): ?RunningOrderItem
    {
        return $production->runningOrder()
            ->where('item_type', $scene->getMorphClass())
            ->where('item_id', $scene->id)
            ->first();
    }

    /**
     * @return array<string, mixed>
     */
    private function heading(string $text): array
    {
        return [
            'uid' => (string) Str::uuid(),
            'type' => 'heading',
            'character_id' => null,
            'speaker' => null,
            'literal' => false,
            'content' => [['type' => 'text', 'text' => $text]],
        ];
    }
}
