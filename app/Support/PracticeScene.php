<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\Block;
use App\Models\MusicItem;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Scene;
use App\Models\TtsClip;

/**
 * A scene as a row of cards for one player.
 */
readonly class PracticeScene
{
    public function __construct(private Scene $scene, private ProductionMember $member, private LineCast $cast) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function cards(): array
    {
        $voices = new VoiceResolver($this->scene, $this->cast);
        $music = MusicPlaces::playedIn($this->scene);
        $cards = $this->music($music, MusicPlace::BEFORE);

        foreach ($this->scene->blocks()->with('character')->get() as $block) {
            $text = trim($block->plain_text);

            if ($text === '') {
                continue;
            }

            $spoken = BlockContent::spoken($block->content);
            $isLine = $block->type === BlockType::Dialogue && $spoken !== '';
            $card = [
                'uid' => $block->uid,
                'type' => $block->type->value,
                'parts' => BlockContent::parts($block->content),
                'spoken' => $isLine ? $spoken : $text,
            ];

            if ($isLine) {
                $voice = $voices->of($block);
                $card['line'] = [
                    'speaker' => $block->character->name ?? $block->speaker ?? '',
                    'is_mine' => $this->isMine($block),
                    'cue' => CueExtractor::of($spoken),
                    'changed_in' => $block->changed_in_revision,
                    'awaited' => $voice->awaited,
                    'recording' => $voice->recording === null ? null : [
                        'id' => $voice->recording->id,
                        'by' => $voice->recording->productionMember->display_name,
                        'tag' => $voice->recording->tag(),
                    ],
                ];
            }

            array_push($cards, $card, ...$this->music($music, MusicPlace::IN, $block->id));
        }

        return [...$cards, ...$this->music($music, MusicPlace::AFTER)];
    }

    /**
     * The numbers at this place, as cards.
     *
     * @param  list<MusicPlace>  $places
     * @return list<array<string, mixed>>
     */
    private function music(array $places, string $at, ?int $blockId = null): array
    {
        return array_values(array_map(fn (MusicPlace $place) => [
            'uid' => "music:{$place->item->id}",
            'type' => 'music',
            'parts' => [],
            'spoken' => '',
            'music' => [
                'id' => $place->item->id,
                'title' => $place->item->title,
                'duration_ms' => $place->item->recording_duration_ms,
                'tag' => $place->item->tag(),
            ],
        ], array_filter($places, fn (MusicPlace $place) => $place->at === $at && $place->blockId === $blockId)));
    }

    /**
     * What the server says here, per paragraph. Apart from the cards, because
     * it may still be at work while someone practises.
     *
     * @return array<string, array{id: int, tag: string}>
     */
    public function clips(): array
    {
        $voices = new VoiceResolver($this->scene, $this->cast);
        $clips = [];

        foreach ($this->scene->blocks()->get() as $block) {
            $clip = $voices->of($block)->clip;

            if ($clip !== null) {
                $clips[$block->uid] = ['id' => $clip->id, 'tag' => substr($clip->text_hash, 0, 8)];
            }
        }

        return $clips;
    }

    /**
     * The files that would be heard, each once: of a line the recording, else
     * what the server says.
     *
     * @param  list<array<string, mixed>>  $cards
     * @param  array<string, array{id: int, tag: string}>  $clips
     * @return list<array{route: string, id: int, tag: string|null, path: string, speaker: string|null}>
     */
    public function sounds(array $cards, array $clips): array
    {
        $recordings = Recording::query()->whereIn('id', array_filter(array_map(fn (array $card) => $card['line']['recording']['id'] ?? null, $cards)))->pluck('path', 'id');
        $music = MusicItem::query()->whereIn('id', array_filter(array_map(fn (array $card) => $card['music']['id'] ?? null, $cards)))->pluck('recording_path', 'id');
        $said = TtsClip::query()->whereIn('id', array_column($clips, 'id'))->pluck('path', 'id');
        $sounds = [];

        foreach ($cards as $card) {
            [$route, $paths, $file] = match (true) {
                isset($card['music']) => ['productions.music.recording.show', $music, $card['music']],
                isset($card['line']['recording']) => ['productions.recording.audio', $recordings, $card['line']['recording']],
                default => ['productions.practice.clip', $said, $clips[$card['uid']] ?? null],
            };
            $path = $file === null ? null : $paths->get($file['id']);

            if ($file !== null && $path !== null) {
                $sounds["{$route}-{$file['id']}"] = [
                    'route' => $route, 'id' => $file['id'], 'tag' => $file['tag'], 'path' => $path,
                    'speaker' => $card['line']['speaker'] ?? null,
                ];
            }
        }

        return array_values($sounds);
    }

    /**
     * The parts this player has here, as 'Marilou A'.
     *
     * @return list<string>
     */
    public function roles(): array
    {
        $roles = [];

        foreach ($this->scene->blocks()->where('type', BlockType::Dialogue)->get() as $block) {
            foreach ($this->cast->playing($block, $this->scene)->where('production_member_id', $this->member->id) as $casting) {
                $roles[] = trim("{$casting->character->name} {$casting->generation?->letter}");
            }
        }

        return array_values(array_unique($roles));
    }

    /** Also where it is still open which of two players says it. */
    private function isMine(Block $block): bool
    {
        return $this->cast->playing($block, $this->scene)->contains('production_member_id', $this->member->id);
    }
}
