<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Enums\RecordingGroup;
use App\Models\Block;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Recording;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * The lines of a player, per scene, and what is still to be recorded.
 */
readonly class RecordingTodo
{
    /**
     * @param  Collection<int, Scene>  $scenes  in running order
     * @param  array<int, list<RecordingLine>>  $lines  by scene
     */
    private function __construct(private Collection $scenes, private array $lines) {}

    public static function of(ProductionMember $member, ?Scene $only = null): self
    {
        return self::read($member->production, $only, $member->id)[$member->id] ?? self::none();
    }

    /**
     * @return array<int, self> per member with lines
     */
    public static function all(Production $production): array
    {
        return self::read($production);
    }

    public static function none(): self
    {
        return new self(collect(), []);
    }

    /**
     * @return array<int, self> by member
     */
    private static function read(Production $production, ?Scene $only = null, ?int $memberId = null): array
    {
        $cast = new LineCast($production);
        $scenes = Scene::inOrder($production)
            ->when($only !== null, fn (Collection $scenes) => $scenes->where('id', $only?->id))
            ->toBase();
        $blocks = Block::query()
            ->whereIn('scene_id', $scenes->pluck('id'))
            ->where('type', BlockType::Dialogue)
            ->with('character')
            ->orderBy('position')
            ->orderBy('id')
            ->get()
            ->groupBy('scene_id');
        $recordings = Recording::query()
            ->whereIn('production_member_id', $production->members()->when($memberId !== null, fn ($members) => $members->whereKey($memberId))->select('id'))
            ->whereNotNull('block_id')
            ->get()
            ->toBase()
            ->keyBy(fn (Recording $recording) => "{$recording->block_id}-{$recording->production_member_id}");
        $lines = [];

        foreach ($scenes as $scene) {
            $cue = null;

            foreach ($blocks->get($scene->id, collect()) as $block) {
                $text = BlockContent::spoken($block->content);

                if ($text === '') {
                    continue;
                }

                $casting = $cast->of($block, $scene);

                if ($casting !== null && ($memberId === null || $casting->production_member_id === $memberId)) {
                    $id = $casting->production_member_id;
                    $lines[$id][$scene->id][] = new RecordingLine($block, $casting, $recordings->get("{$block->id}-{$id}"), $cue);
                }

                $cue = ['speaker' => $block->character->name ?? (string) $block->speaker, 'text' => CueExtractor::of($text)];
            }
        }

        return array_map(fn (array $own) => new self($scenes->filter(fn (Scene $scene) => isset($own[$scene->id]))->values(), $own), $lines);
    }

    /**
     * @return Collection<int, Scene>
     */
    public function scenes(): Collection
    {
        return $this->scenes;
    }

    /**
     * @return list<RecordingLine>
     */
    public function lines(?Scene $scene = null): array
    {
        return $scene === null ? array_merge(...array_values($this->lines)) : $this->lines[$scene->id] ?? [];
    }

    public function line(Block $block): ?RecordingLine
    {
        return collect($this->lines())->first(fn (RecordingLine $line) => $line->block->id === $block->id);
    }

    /**
     * @return array<string, int> per group
     */
    public function counts(?Scene $scene = null): array
    {
        $groups = array_count_values(array_map(fn (RecordingLine $line) => $line->group->value, $this->lines($scene)));

        return [...array_fill_keys(array_column(RecordingGroup::cases(), 'value'), 0), ...$groups];
    }

    /** How many still have to be recorded. */
    public function open(?Scene $scene = null): int
    {
        return count($this->lines($scene)) - $this->counts($scene)[RecordingGroup::Done->value];
    }

    /** An estimate for what is left. */
    public function minutes(): int
    {
        $open = array_filter($this->lines(), fn (RecordingLine $line) => $line->group !== RecordingGroup::Done);

        return (int) ceil(array_sum(array_map(fn (RecordingLine $line) => $line->seconds(), $open)) / 60);
    }
}
