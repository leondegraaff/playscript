<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\Block;
use App\Models\Character;
use App\Models\Production;
use Illuminate\Support\Facades\DB;

/**
 * Which voice of the server a character has. Whoever speaks and has none yet
 * gets the one that is heard least in the same scenes, and keeps it: a voice
 * that changes along with the script would only confuse.
 */
class VoiceCast
{
    /**
     * @return array<int, string> per character; empty without the server
     */
    public static function of(Production $production): array
    {
        if (! TtsGenerator::speaks($production)) {
            return [];
        }

        $voices = self::chosen($production);
        $speaks = self::scenes($production);

        return array_diff_key($speaks, $voices) === [] ? $voices : self::fill($production, $speaks);
    }

    /**
     * @param  array<int, list<int>>  $speaks
     * @return array<int, string>
     */
    private static function fill(Production $production, array $speaks): array
    {
        return DB::transaction(function () use ($production, $speaks): array {
            $production->lock();
            $voices = self::chosen($production);

            foreach ($production->characters()->reorder('id')->get(['id']) as $character) {
                if (isset($voices[$character->id]) || ! isset($speaks[$character->id])) {
                    continue;
                }

                $scenes = $speaks[$character->id];
                // The first of the least heard, in the order of the config.
                $voice = collect(self::all())->keys()->sortBy(function (string $voice) use ($voices, $speaks, $scenes): array {
                    $others = array_keys($voices, $voice, true);
                    $shared = array_sum(array_map(fn (int $id) => count(array_intersect($scenes, $speaks[$id] ?? [])), $others));

                    return [$shared, count($others)];
                })->firstOrFail();
                $voices[$character->id] = $voice;
                Character::query()->whereKey($character->id)->update(['tts_voice' => $voice]);
            }

            return $voices;
        });
    }

    /**
     * @return array<string, array{model: string, pitch: float, length: float}>
     */
    public static function all(): array
    {
        return config('voices.characters');
    }

    /**
     * @return array<int, string> without voices that no longer exist
     */
    private static function chosen(Production $production): array
    {
        return array_filter(
            $production->characters()->whereNotNull('tts_voice')->pluck('tts_voice', 'id')->all(),
            fn (string $voice) => isset(self::all()[$voice]),
        );
    }

    /**
     * @return array<int, list<int>> the scenes in which each character speaks
     */
    private static function scenes(Production $production): array
    {
        $scenes = [];
        $rows = Block::query()
            ->whereRelation('scene', 'production_id', $production->id)
            ->where('type', BlockType::Dialogue)
            ->whereNotNull('character_id')
            ->distinct()
            ->get(['character_id', 'scene_id']);

        foreach ($rows as $row) {
            $scenes[(int) $row->character_id][] = $row->scene_id;
        }

        return $scenes;
    }
}
