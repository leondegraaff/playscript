<?php

namespace App\Actions;

use App\Enums\EventKind;
use App\Models\Event;
use App\Models\EventSlot;
use Illuminate\Validation\ValidationException;

/**
 * Divides a fitting into times. A time that someone already has never goes
 * by itself.
 */
class SyncSlots
{
    public function handle(Event $event): void
    {
        if ($event->kind !== EventKind::Fitting) {
            return;
        }

        $times = self::times($event->start_time, $event->end_time, (int) $event->slot_minutes);
        $gone = $event->slots()->with('member')->get()->reject(fn (EventSlot $slot) => in_array($slot->start_time, $times, true));
        $taken = $gone->whereNotNull('production_member_id');

        if ($taken->isNotEmpty()) {
            throw ValidationException::withMessages(['slot_minutes' => __('planning.slots_in_use', [
                'slots' => $taken->map(fn (EventSlot $slot) => "{$slot->start_time} ({$slot->member?->display_name})")->join(', '),
            ])]);
        }

        $event->slots()->whereKey($gone->pluck('id'))->delete();

        foreach (array_diff($times, $event->slots()->get()->pluck('start_time')->all()) as $time) {
            $event->slots()->create(['start_time' => $time]);
        }
    }

    /**
     * Only whole slots fit.
     *
     * @return list<string>
     */
    public static function times(string $start, string $end, int $minutes): array
    {
        [$from, $until] = array_map(fn (string $time) => (int) substr($time, 0, 2) * 60 + (int) substr($time, 3, 2), [$start, $end]);
        $times = [];

        for ($time = $from; $minutes > 0 && $time + $minutes <= $until; $time += $minutes) {
            $times[] = sprintf('%02d:%02d', intdiv($time, 60), $time % 60);
        }

        return $times;
    }
}
