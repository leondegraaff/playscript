<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\BlockType;
use App\Models\Annotation;
use App\Models\Block;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * What follows from the text of one scene. Nothing of this is stored.
 */
class SceneSummary
{
    /**
     * @param  Collection<int, Block>  $blocks  in order, with annotations
     */
    public function __construct(
        private readonly Collection $blocks,
        private readonly Subjects $subjects,
    ) {}

    public static function of(Scene $scene, ?Subjects $subjects = null): self
    {
        return new self($scene->blocks()->with('annotations')->get(), $subjects ?? Subjects::of($scene->production));
    }

    /**
     * Everyone who speaks, comes on or goes off, in order of appearance.
     *
     * @return list<int>
     */
    public function onStage(): array
    {
        $ids = $this->blocks->flatMap(fn (Block $block) => [
            $block->type === BlockType::Dialogue ? $block->character_id : null,
            ...$block->annotations->where('type', AnnotationType::Entrance)->pluck('subject_id'),
        ]);

        return array_values($ids->filter(fn (?int $id) => $this->subjects->characters->has($id))->unique()->all());
    }

    /**
     * @return list<string>
     */
    public function unknownSpeakers(): array
    {
        return array_values($this->blocks
            ->filter(fn (Block $block) => $block->type === BlockType::Dialogue && $block->character_id === null && $block->speaker !== null)
            ->unique(fn (Block $block) => SpeakerNames::key((string) $block->speaker))
            ->map(fn (Block $block) => (string) $block->speaker)
            ->all());
    }

    /**
     * Every prop once, with whoever is named where it is marked.
     *
     * @return list<array{id: int|null, name: string, mentions: int, used_by: list<int>}>
     */
    public function props(): array
    {
        $props = [];

        foreach ($this->blocks as $block) {
            foreach ($block->annotations->where('type', AnnotationType::Prop) as $annotation) {
                $name = $this->subjects->name($annotation->subject_type, $annotation->subject_id);
                $key = $name === null ? $annotation->mark_id : (string) $annotation->subject_id;

                $props[$key] ??= ['id' => $name === null ? null : $annotation->subject_id, 'name' => $name ?? $annotation->text, 'marks' => [], 'used_by' => []];
                $props[$key]['marks'][$annotation->mark_id] = true;
                $props[$key]['used_by'] = array_values(array_unique([...$props[$key]['used_by'], ...$this->usersIn($block)]));
            }
        }

        return array_map(
            fn (array $prop) => ['id' => $prop['id'], 'name' => $prop['name'], 'mentions' => count($prop['marks']), 'used_by' => $prop['used_by']],
            array_values($props),
        );
    }

    /**
     * What to call the marks of one type, in order.
     *
     * @return list<string>
     */
    public function labels(AnnotationType $type): array
    {
        return array_values($this->blocks
            ->flatMap(fn (Block $block) => $block->annotations->where('type', $type))
            ->unique('mark_id')
            ->map(fn (Annotation $annotation) => $annotation->data['note']
                ?? $this->subjects->name($annotation->subject_type, $annotation->subject_id)
                ?? $annotation->text)
            ->all());
    }

    public function freeCount(): int
    {
        return $this->blocks->filter(fn (Block $block) => $block->type === BlockType::Free && trim($block->plain_text) !== '')->count();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'on_stage' => array_map(fn (int $id) => $this->subjects->name('character', $id), $this->onStage()),
            'unknown' => $this->unknownSpeakers(),
            'props' => $this->props(),
            'questions' => $this->labels(AnnotationType::Question),
            'set' => $this->labels(AnnotationType::Set),
            'light' => $this->labels(AnnotationType::Light),
            'sound' => $this->labels(AnnotationType::Sound),
            'music' => $this->labels(AnnotationType::Music),
            'free' => $this->freeCount(),
        ];
    }

    /**
     * In a line that is the speaker. A name within spoken words is only talk.
     *
     * @return list<int>
     */
    private function usersIn(Block $block): array
    {
        if ($block->type === BlockType::Dialogue) {
            return $block->character_id === null ? [] : [$block->character_id];
        }

        $entrances = $block->annotations->where('type', AnnotationType::Entrance)->pluck('subject_id');

        return array_values(collect([...$entrances, ...$this->subjects->charactersIn($block->plain_text)])
            ->filter(fn (?int $id) => $this->subjects->characters->has($id))
            ->unique()
            ->all());
    }
}
