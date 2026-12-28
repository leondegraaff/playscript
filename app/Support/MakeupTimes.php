<?php

namespace App\Support;

use App\Models\MakeupSlot;
use App\Models\Production;

/**
 * When everyone sits down and is done, and how long that is before they are
 * needed: the start of the play, or the first time they come on.
 *
 * @phpstan-type Row array{member_id: int, player: string, role: string, chair: int, position: int, duration_minutes: int, start: string, end: string, entrance: string|null, is_later: bool, margin: int, is_tight: bool, is_roomy: bool, is_done: bool}
 */
class MakeupTimes
{
    /** From here on nobody has to look at the clock. */
    private const ROOMY_ABOVE = 60;

    /** @var list<Row> by time, and then by chair */
    public readonly array $rows;

    /** When the last one is done. */
    public readonly ?string $lastDone;

    public function __construct(Production $production, MakeupPlanner $planner)
    {
        $clock = new SceneClock($production, $planner->appearances->scenes);
        $curtain = TimeOfDay::minutes($planner->event->start_time);
        $start = TimeOfDay::minutes($planner->plan->start_time);
        $now = [];
        $rows = [];

        foreach ($planner->slots as $slot) {
            $sits = $now[$slot->chair] ?? $start;
            $done = $now[$slot->chair] = $sits + $slot->duration_minutes;
            $rows[] = [$sits, $done, $this->row($planner, $clock, $slot, $sits, $done, $curtain)];
        }

        usort($rows, fn (array $a, array $b) => [$a[0], $a[2]['chair']] <=> [$b[0], $b[2]['chair']]);
        $this->rows = array_column($rows, 2);
        $this->lastDone = $rows === [] ? null : TimeOfDay::at(max(array_column($rows, 1)));
    }

    /**
     * @return array<int, string> by member
     */
    public function starts(): array
    {
        return array_column($this->rows, 'start', 'member_id');
    }

    /**
     * @return Row
     */
    private function row(MakeupPlanner $planner, SceneClock $clock, MakeupSlot $slot, int $sits, int $done, int $curtain): array
    {
        $look = $slot->look;
        $first = $planner->appearances->of($look->casting)[0] ?? null;
        $isLater = $first !== null && $first['scene_index'] > 0;
        $margin = $curtain - $done + ($isLater ? (int) floor($clock->at($first['scene'], $first['block'])['start'] / 60) : 0);

        return [
            'member_id' => $slot->production_member_id,
            'player' => $look->player()->display_name,
            'role' => $look->name(),
            'chair' => $slot->chair,
            'position' => $slot->position,
            'duration_minutes' => $slot->duration_minutes,
            'start' => TimeOfDay::at($sits),
            'end' => TimeOfDay::at($done),
            'entrance' => $first === null ? null : ucfirst(Appearances::place($first['scene'], [])),
            'is_later' => $isLater,
            'margin' => $margin,
            'is_tight' => $margin < $planner->plan->min_margin_minutes,
            'is_roomy' => $isLater && $margin > self::ROOMY_ABOVE,
            'is_done' => $slot->done_at !== null,
        ];
    }
}
