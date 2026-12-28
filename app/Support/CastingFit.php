<?php

namespace App\Support;

use App\Enums\AvailabilityStatus;
use App\Enums\BlockType;
use App\Enums\EventKind;
use App\Models\AvailabilityRound;
use App\Models\Block;
use App\Models\CandidateDate;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use Illuminate\Support\Collection;

/**
 * How large each role is, and how often its players can come. These are
 * counts and no verdict: there is no score, no order and no advice here.
 *
 * @phpstan-import-type Place from CastingPlan
 *
 * @phpstan-type Count array{yes: int, maybe: int, partial: int, open: int, total: int}
 * @phpstan-type Together array{scene: string, count: int, was: int, unknown: int}
 */
class CastingFit
{
    /** @var array<int, array{label: string, is_planned: bool, keys: list<string>}> by scene, in the order of the evening */
    private array $scenes = [];

    /** @var array<string, int> by role */
    private array $lines = [];

    private readonly AvailabilityMatrix $matrix;

    public readonly ?AvailabilityRound $round;

    /** @var Collection<int, CandidateDate> */
    private readonly Collection $rehearsals;

    /** @var Collection<int, CandidateDate> */
    private readonly Collection $performances;

    public function __construct(Production $production, private readonly CastingPlan $plan)
    {
        foreach ((new ScenePlan($production))->cast() as ['scene' => $scene, 'is_planned' => $isPlanned, 'characters' => $characters]) {
            $this->read($scene, $isPlanned, $characters);
        }

        $this->matrix = AvailabilityMatrix::of($production);
        // The last one that was asked for this.
        $this->round = $this->matrix->rounds->where('is_for_casting', true)->last();
        $dates = $this->round?->dates->toBase() ?? collect();
        $this->rehearsals = $dates->filter(fn (CandidateDate $date) => in_array($date->kind, [null, EventKind::Rehearsal, EventKind::RunThrough], true))->values();
        $this->performances = $dates->filter(fn (CandidateDate $date) => in_array($date->kind, [EventKind::DressRehearsal, EventKind::Performance], true))->values();
    }

    /**
     * @return list<array{key: string, name: string, member_id: int|null, scenes: list<array{label: string, is_planned: bool, is_in: bool}>, scene_count: int, lines: int}>
     */
    public function roles(): array
    {
        return array_values($this->plan->places->map(fn (array $place) => [
            'key' => $place['key'],
            'name' => $place['name'],
            'member_id' => $place['member_id'],
            'scenes' => array_values(array_map(fn (array $scene) => [
                'label' => $scene['label'], 'is_planned' => $scene['is_planned'], 'is_in' => in_array($place['key'], $scene['keys'], true),
            ], $this->scenes)),
            'scene_count' => count($this->scenesOf([$place['key']])),
            'lines' => $this->lines[$place['key']] ?? 0,
        ])->all());
    }

    /**
     * Everyone who plays, by name, with what there is to know for this role.
     *
     * @return list<array<string, mixed>>
     */
    public function candidates(string $key): array
    {
        $cast = $this->plan->places->pluck('member_id')->filter()->flip();

        return array_values($this->plan->members
            ->filter(fn (ProductionMember $member) => $member->isPlayer() || $cast->has($member->id))
            ->map(fn (ProductionMember $member) => $this->candidate($member, $key))
            ->all());
    }

    /**
     * @return array<string, mixed>
     */
    private function candidate(ProductionMember $member, string $key): array
    {
        $others = $this->rolesOf($member->id, $key);
        $mine = $this->scenesOf([$key]);
        $reply = match (true) {
            $this->round === null => null,
            $this->hasReplied($member->id) => 'given',
            $this->matrix->isAsked($member->id, $this->round) => 'none',
            default => 'not_asked',
        };

        return [
            'id' => $member->id,
            'name' => $member->display_name,
            'wish' => $member->application?->part_size?->value,
            'note' => $member->application?->note,
            // Without a reply there are no numbers, because that is no 'cannot'.
            'reply' => $reply,
            'rehearsals' => $reply === 'given' ? $this->count($member->id, $this->rehearsals) : null,
            'performances' => $reply === 'given' ? $this->count($member->id, $this->performances) : null,
            'together' => $reply === 'given' ? $this->together($member->id, $key) : null,
            'has' => array_map(fn (string $other) => $this->plan->places[$other]['name'], $others),
            'has_scenes' => count($this->scenesOf($others)),
            'clashes' => $this->clashes($others, $mine),
        ];
    }

    /**
     * The scene in which someone can least often rehearse with those who are
     * already in it. A scene with someone who has not replied is not counted,
     * but it is told.
     *
     * @return Together|null when there is nobody to be together with
     */
    private function together(int $memberId, string $key): ?array
    {
        $least = null;
        $unknown = 0;

        foreach ($this->scenesOf([$key]) as $sceneId) {
            $others = collect($this->scenes[$sceneId]['keys'])
                ->reject(fn (string $other) => $other === $key)
                ->map(fn (string $other) => $this->plan->places[$other]['member_id'])
                ->filter(fn (?int $id) => $id !== null && $id !== $memberId)
                ->unique()
                ->values()
                ->all();

            if ($others === []) {
                continue;
            }

            if (! collect($others)->every($this->hasReplied(...))) {
                $unknown++;

                continue;
            }

            $count = $this->countAll([$memberId, ...$others]);

            if ($least === null || $count < $least['count']) {
                $least = ['scene' => $this->scenes[$sceneId]['label'], 'count' => $count, 'was' => $this->countAll($others)];
            }
        }

        return $least === null && $unknown === 0
            ? null
            : [...($least ?? ['scene' => '', 'count' => 0, 'was' => 0]), 'unknown' => $unknown];
    }

    /**
     * @param  array<int, int>  $memberIds
     */
    private function countAll(array $memberIds): int
    {
        return $this->rehearsals->filter(fn (CandidateDate $date) => collect($memberIds)
            ->every(fn (int $id) => $this->matrix->answer($id, $date)->status === AvailabilityStatus::Yes))->count();
    }

    /**
     * @param  Collection<int, CandidateDate>  $dates
     * @return Count
     */
    private function count(int $memberId, Collection $dates): array
    {
        $statuses = $dates->countBy(fn (CandidateDate $date) => $this->matrix->answer($memberId, $date)->status->value);

        return [
            'yes' => $statuses->get(AvailabilityStatus::Yes->value, 0),
            'maybe' => $statuses->get(AvailabilityStatus::Maybe->value, 0),
            'partial' => $statuses->get(AvailabilityStatus::Partial->value, 0),
            // Added after someone confirmed.
            'open' => $statuses->get(AvailabilityStatus::None->value, 0),
            'total' => $dates->count(),
        ];
    }

    private function hasReplied(int $memberId): bool
    {
        return $this->round !== null
            && $this->matrix->isAsked($memberId, $this->round)
            && $this->round->confirmations->contains('production_member_id', $memberId);
    }

    /**
     * @return list<string> the other roles that someone has on paper
     */
    private function rolesOf(int $memberId, string $except): array
    {
        return array_values($this->plan->places
            ->filter(fn (array $place) => $place['member_id'] === $memberId && $place['key'] !== $except)
            ->pluck('key')
            ->all());
    }

    /**
     * @param  list<string>  $keys
     * @return list<int>
     */
    private function scenesOf(array $keys): array
    {
        return array_keys(array_filter($this->scenes, fn (array $scene) => array_intersect($scene['keys'], $keys) !== []));
    }

    /**
     * Where someone would be on stage twice. It may be meant that way.
     *
     * @param  list<string>  $others
     * @param  list<int>  $mine
     * @return list<array{scene: string, roles: list<string>}>
     */
    private function clashes(array $others, array $mine): array
    {
        $clashes = [];

        foreach ($mine as $sceneId) {
            $roles = array_intersect($others, $this->scenes[$sceneId]['keys']);

            if ($roles !== []) {
                $clashes[] = [
                    'scene' => $this->scenes[$sceneId]['label'],
                    'roles' => array_values(array_map(fn (string $key) => $this->plan->places[$key]['name'], $roles)),
                ];
            }
        }

        return $clashes;
    }

    /**
     * @param  list<int>  $characters
     */
    private function read(Scene $scene, bool $isPlanned, array $characters): void
    {
        $generations = $scene->generations->pluck('id');
        // A scene that is not of a generation asks for all of them.
        $isIn = fn (array $place) => $place['generation_id'] === null || $generations->isEmpty() || $generations->contains($place['generation_id']);
        $inScene = $this->plan->places->filter(fn (array $place) => in_array($place['character_id'], $characters, true) && $isIn($place));
        $label = (string) ($scene->number ?? $scene->title);

        $this->scenes[$scene->id] = ['label' => $label, 'is_planned' => $isPlanned, 'keys' => array_values($inScene->pluck('key')->all())];

        foreach ($inScene as $key => $place) {
            $this->lines[$key] = ($this->lines[$key] ?? 0) + $scene->blocks
                ->filter(fn (Block $block) => $block->type === BlockType::Dialogue
                    && $block->character_id === $place['character_id']
                    && ($place['generation_id'] === null || $block->generation_id === null || $block->generation_id === $place['generation_id']))
                ->count();
        }
    }
}
