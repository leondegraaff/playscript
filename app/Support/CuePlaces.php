<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Enums\CueKind;
use App\Enums\Language;
use App\Models\Annotation;
use App\Models\Cue;
use App\Models\MusicItem;
use App\Models\Production;
use App\Models\Scene;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Where in the evening the cues are, read from the script: the marks for
 * light and sound, and the numbers in the running order.
 *
 * @phpstan-type Source array{kind: CueKind, scene_id: int|null, text: string, moment: string, place: list<int>}
 */
class CuePlaces
{
    /** The parts of a scene in which a cue can be, in order. */
    private const START = -1;

    private const TEXT = 0;

    private const END = 1;

    private const AFTER = 2;

    /**
     * @param  array<int, int>  $scenes  the place of each scene
     * @param  array<string, Source>  $marks  by the id of the mark
     * @param  array<int, Source>  $music  by the id of the number
     */
    private function __construct(
        private readonly array $scenes,
        public readonly array $marks,
        public readonly array $music,
    ) {}

    public static function of(Production $production): self
    {
        $scenes = [];
        $music = [];
        $previous = null;
        $waiting = [];

        foreach ($production->runningOrder()->with('item')->get() as $row) {
            if ($row->item instanceof Scene) {
                $scenes[$row->item->id] = count($scenes);
                $previous = $row->item->id;

                // What sounds before the first scene is at its start.
                foreach ($waiting as $index => $item) {
                    $music[$item->id] = self::start($item, $previous, 'start', [0, self::START, $index - count($waiting), 0]);
                }

                $waiting = [];
            } elseif ($previous === null) {
                $waiting[] = $row->item;
            } else {
                $music[$row->item->id] = self::start($row->item, $previous, 'end', [$scenes[$previous], self::AFTER, $row->position, 0]);
            }
        }

        foreach ($waiting as $index => $item) {
            $music[$item->id] = self::start($item, null, 'start', [0, self::START, $index, 0]);
        }

        return new self($scenes, self::marks($production, $scenes), $music);
    }

    /**
     * The script from start to end; what is no longer in it comes last.
     *
     * @param  Collection<int, Cue>  $cues
     * @return Collection<int, Cue>
     */
    public function sorted(Collection $cues): Collection
    {
        return $cues->sort(fn (Cue $a, Cue $b) => [$this->placeOf($a), $a->id] <=> [$this->placeOf($b), $b->id])->values();
    }

    /**
     * @return list<int> to compare with that of another
     */
    public function placeOf(Cue $cue): array
    {
        if ($cue->isOrphaned()) {
            return [PHP_INT_MAX, 0, 0, 0];
        }

        $place = $this->sourceOf($cue)['place'] ?? null;
        $isEnd = Language::isText($cue->moment ?? '', 'messages.cue_moment.end');

        return $place ?? [$this->scenes[$cue->scene_id] ?? PHP_INT_MAX, $isEnd ? self::END : self::START, 0, 0];
    }

    public function momentOf(Cue $cue): ?string
    {
        return $this->sourceOf($cue)['moment'] ?? $cue->moment;
    }

    /**
     * @return Source|null
     */
    public function sourceOf(Cue $cue): ?array
    {
        return $this->marks[$cue->mark_id ?? ''] ?? $this->music[$cue->music_item_id ?? 0] ?? null;
    }

    /**
     * @param  list<int>  $place
     * @return Source
     */
    private static function start(MusicItem $item, ?int $sceneId, string $moment, array $place): array
    {
        return [
            'kind' => CueKind::Sound,
            'scene_id' => $sceneId,
            'text' => (string) __('messages.cue_music', ['title' => $item->title]),
            'moment' => (string) __("messages.cue_moment.{$moment}"),
            'place' => $place,
        ];
    }

    /**
     * @param  array<int, int>  $scenes
     * @return array<string, Source>
     */
    private static function marks(Production $production, array $scenes): array
    {
        $marks = [];

        $rows = Annotation::query()
            ->with(['block' => fn ($query) => $query->select('id', 'scene_id', 'position', 'type', 'speaker', 'plain_text')])
            ->whereIn('type', array_column(CueKind::cases(), 'value'))
            ->whereRelation('block.scene', 'production_id', $production->id)
            ->orderBy('id')
            ->get();

        foreach ($rows as $row) {
            $block = $row->block;
            $isSpoken = $block->type === BlockType::Dialogue && $block->speaker !== null;

            $marks[$row->mark_id] ??= [
                'kind' => CueKind::from($row->type->value),
                'scene_id' => $block->scene_id,
                'text' => $row->data['note'] ?? $row->text,
                'moment' => $isSpoken
                    ? $block->speaker.': "'.Str::limit(Str::squish($block->plain_text), 120, '...', true).'"'
                    : $row->text,
                'place' => [$scenes[$block->scene_id] ?? PHP_INT_MAX, self::TEXT, $block->position, $row->id],
            ];
        }

        return $marks;
    }
}
