<?php

namespace App\Actions;

use App\Enums\BlockType;
use App\Enums\CharacterKind;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use App\Models\Scene;
use App\Support\SpeakerNames;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Decides who the unknown speakers are, in every scene but the one that is
 * open in the editor: that handles its own text, where the choice can be undone.
 *
 * @phpstan-type Choice array{speaker: string, character_id?: int|null, alias_of?: string|null, is_plain?: bool}
 */
class AssignSpeakers
{
    public function __construct(private readonly SaveCharacter $save) {}

    /**
     * @param  list<Choice>  $choices
     * @return array<string, Character|null> by name as given; null is plain text
     */
    public function handle(Production $production, array $choices, int $exceptScene): array
    {
        $result = DB::transaction(function () use ($production, $choices): array {
            $production->lock();
            $result = [];

            // An alias may be of someone who becomes a character just now.
            usort($choices, fn (array $a, array $b) => isset($a['alias_of']) <=> isset($b['alias_of']));

            foreach ($choices as $choice) {
                $result[$choice['speaker']] = ($choice['is_plain'] ?? false) ? null : $this->character($production, $choice);
            }

            return $result;
        });

        $byKey = [];

        foreach ($result as $speaker => $character) {
            $byKey[SpeakerNames::key((string) $speaker)] = $character;
        }

        foreach ($production->scenes()->whereKeyNot($exceptScene)->pluck('id') as $sceneId) {
            DB::transaction(fn () => $this->assign($sceneId, $byKey));
        }

        return $result;
    }

    /**
     * @param  Choice  $choice
     */
    private function character(Production $production, array $choice): Character
    {
        $speaker = $choice['speaker'];
        $names = SpeakerNames::of($production);
        $known = $names[SpeakerNames::key($speaker)] ?? null;
        $id = $choice['character_id'] ?? null;

        if (isset($choice['alias_of'])) {
            $id = ($names[SpeakerNames::key($choice['alias_of'])] ?? throw ValidationException::withMessages([
                'speaker' => __('messages.name_unknown', ['name' => $choice['alias_of']]),
            ]))->id;
        }

        if ($known !== null) {
            return $id === null || $known->id === $id
                ? $known
                : throw ValidationException::withMessages([
                    'speaker' => __('messages.name_taken', ['name' => $speaker, 'character' => $known->name]),
                ]);
        }

        if ($id === null) {
            return $this->save->handle($production, new Character, $speaker, [], CharacterKind::Supporting);
        }

        $character = $production->characters()->with('aliases')->findOrFail($id);

        return $this->save->handle($production, $character, $character->name, [...array_values($character->aliases->pluck('alias')->all()), $speaker], $character->kind);
    }

    /**
     * A paragraph someone is working in keeps its question.
     *
     * @param  array<string, Character|null>  $byKey
     */
    private function assign(int $sceneId, array $byKey): void
    {
        $scene = Scene::query()->whereKey($sceneId)->lockForUpdate()->first();
        $blocks = Block::query()
            ->where('scene_id', $sceneId)
            ->where('type', BlockType::Dialogue)
            ->whereNull('character_id')
            ->whereNotNull('speaker')
            ->get()
            ->filter(fn (Block $block) => ! $block->isLocked() && array_key_exists(SpeakerNames::key((string) $block->speaker), $byKey));

        if ($scene === null || $blocks->isEmpty()) {
            return;
        }

        $scene->text_version++;
        $scene->save();

        foreach ($blocks->groupBy(fn (Block $block) => SpeakerNames::key((string) $block->speaker)) as $key => $group) {
            $character = $byKey[$key];

            if ($character !== null) {
                Block::query()->whereIn('id', $group->pluck('id'))->update([
                    'character_id' => $character->id,
                    'version' => $scene->text_version,
                    'last_client' => null,
                ]);

                continue;
            }

            foreach ($group as $block) {
                $name = "{$block->speaker}: ";
                $block->update([
                    'type' => BlockType::Free,
                    'speaker' => null,
                    'is_literal' => true,
                    'content' => [['type' => 'text', 'text' => $name], ...$block->content],
                    'plain_text' => $name.$block->plain_text,
                    'version' => $scene->text_version,
                    'last_client' => null,
                ]);
            }
        }
    }
}
