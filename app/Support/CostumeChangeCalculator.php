<?php

namespace App\Support;

use App\Models\CostumeChangeNote;
use App\Models\Look;
use App\Models\Production;
use App\Models\Scene;

/**
 * Who has to change between which looks, and how much time there is. Nothing
 * of this is stored; only what the department says about it is.
 *
 * @phpstan-import-type Moment from Appearances
 *
 * @phpstan-type Change array{key: string, member_id: int, player: string, from: Look, to: Look, scene: Scene, part_id: int|null, when: string, start: float, seconds: int, is_measured: bool, is_tight: bool, note: CostumeChangeNote|null}
 */
class CostumeChangeCalculator
{
    public readonly Appearances $appearances;

    public readonly SceneClock $clock;

    /** @var list<Change> in the order of the evening */
    public readonly array $changes;

    public function __construct(private readonly Production $production, ?Appearances $appearances = null)
    {
        $this->appearances = $appearances ?? new Appearances($production);
        $this->clock = new SceneClock($production, $this->appearances->scenes);
        $looks = $production->looks()->with(['casting.character', 'casting.generation', 'casting.productionMember'])->get()->toBase();
        $notes = CostumeChangeNote::query()->whereIn('to_look_id', $looks->pluck('id'))->with('helper')->get()
            ->keyBy(fn (CostumeChangeNote $note) => self::key($note->from_look_id, $note->to_look_id, $note->to_scene_id, $note->to_scene_part_id));
        $isReliable = $this->clock->isReliable();
        $changes = [];

        foreach ($looks->groupBy(fn (Look $look) => $look->casting->production_member_id) as $own) {
            $moments = $own
                ->flatMap(fn (Look $look) => array_map(fn (array $moment) => [$look, $moment], $this->appearances->of($look->casting)))
                ->sortBy([fn (array $a, array $b) => [$a[1]['scene_index'], $a[1]['block']] <=> [$b[1]['scene_index'], $b[1]['block']]])
                ->values();

            foreach ($moments as $index => [$to, $next]) {
                [$from, $last] = $moments[$index - 1] ?? [$to, $next];

                if ($from->id !== $to->id) {
                    $change = $this->change($from, $last, $to, $next);
                    $changes[] = [
                        ...$change,
                        'is_tight' => $change['seconds'] < $production->tight_change_seconds && ($change['is_measured'] || $isReliable),
                        'note' => $notes->get($change['key']),
                    ];
                }
            }
        }

        usort($changes, fn (array $a, array $b) => $a['start'] <=> $b['start']);
        $this->changes = $changes;
    }

    public static function key(int $fromId, int $toId, int $sceneId, ?int $partId): string
    {
        return "{$fromId}-{$toId}-{$sceneId}-{$partId}";
    }

    /**
     * @return list<Change>
     */
    public function tight(?int $memberId = null): array
    {
        return array_values(array_filter(
            $this->changes,
            fn (array $change) => $change['is_tight'] && ($memberId === null || $change['member_id'] === $memberId),
        ));
    }

    /**
     * For the interface.
     *
     * @param  Change  $change
     * @return array<string, mixed>
     */
    public static function toArray(array $change): array
    {
        return [
            ...collect($change)->only('key', 'player', 'when', 'start', 'seconds', 'is_measured', 'is_tight'),
            'from' => ['id' => $change['from']->id, 'name' => $change['from']->name()],
            'to' => ['id' => $change['to']->id, 'name' => $change['to']->name()],
            'to_scene_id' => $change['scene']->id,
            'to_scene_part_id' => $change['part_id'],
            'what' => $change['note']?->what,
            'help' => $change['note']?->help(),
            'helper_member_id' => $change['note']?->helper_member_id,
            'helper_location' => $change['note']?->helper_location,
            'no_help_needed' => $change['note']->no_help_needed ?? false,
        ];
    }

    /**
     * From going off in one look to coming on in the other. Without a mark
     * someone is on stage for the whole part they speak in, unless the other
     * look is in that same part.
     *
     * @param  Moment  $last
     * @param  Moment  $next
     * @return array{key: string, member_id: int, player: string, from: Look, to: Look, scene: Scene, part_id: int|null, when: string, start: float, seconds: int, is_measured: bool}
     */
    private function change(Look $from, array $last, Look $to, array $next): array
    {
        $gone = $this->clock->at($last['scene'], $last['block']);
        $back = $this->clock->at($next['scene'], $next['block']);
        $isOneStep = $gone['step'] === $back['step'];
        $start = $last['direction'] === 'off' || $isOneStep ? $gone['end'] : $this->clock->steps[$gone['step']]['end'];
        $end = $next['direction'] === 'on' || $isOneStep ? $back['start'] : $this->clock->steps[$back['step']]['start'];
        $partId = $next['part'] === null ? null : $next['scene']->parts[$next['part']]->id;

        return [
            'key' => self::key($from->id, $to->id, $next['scene']->id, $partId),
            'member_id' => $to->casting->production_member_id,
            'player' => $to->player()->display_name,
            'from' => $from,
            'to' => $to,
            'scene' => $next['scene'],
            'part_id' => $partId,
            'when' => $this->when($last, $next),
            'start' => $start,
            ...$this->clock->between($start, $end),
        ];
    }

    /**
     * 'Scène 8, deel 2' or 'Scène 5 naar 6'
     *
     * @param  Moment  $last
     * @param  Moment  $next
     */
    private function when(array $last, array $next): string
    {
        if ($last['scene_index'] !== $next['scene_index']) {
            return (string) __('messages.from_scene_to', ['from' => $last['scene']->number, 'to' => $next['scene']->number]);
        }

        $between = match (true) {
            $next['part'] === null => [],
            $last['part'] !== null && $next['part'] - $last['part'] > 1 => range($last['part'] + 1, $next['part'] - 1),
            default => [$next['part']],
        };

        return ucfirst(Appearances::place($next['scene'], $between));
    }
}
