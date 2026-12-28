<?php

namespace App\Support;

use App\Enums\CueKind;
use App\Models\Cue;
use App\Models\Production;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The next free number, a letter for a cue in between, and new numbers for
 * all of them when someone asks for that.
 */
class CueNumberer
{
    /** Out of the way of any real number. */
    private const ASIDE = 10_000;

    /**
     * @param  Collection<int, Cue>  $others  every other cue of the production
     */
    public static function number(Cue $cue, Collection $others, CuePlaces $places): void
    {
        $same = $others->where('kind', $cue->kind);
        $living = $same->reject(fn (Cue $other) => $other->isOrphaned());
        $place = $places->placeOf($cue);

        if ($living->every(fn (Cue $other) => $places->placeOf($other) <= $place)) {
            $cue->number = (int) $same->max('number') + 1;
            $cue->suffix = '';

            return;
        }

        // Between two others it goes by the number of the one before it; 0
        // when there is none.
        $before = $places->sorted($living->filter(fn (Cue $other) => $places->placeOf($other) <= $place))->last();
        $cue->number = $before->number ?? 0;
        $cue->suffix = self::suffix(array_values($same->where('number', $cue->number)->pluck('suffix')->all()));
    }

    /** In the order of the script. */
    public static function renumber(Production $production): void
    {
        DB::transaction(function () use ($production): void {
            $production->lock();
            $cues = CuePlaces::of($production)->sorted($production->cues()->get());
            $production->cues()->increment('number', self::ASIDE);

            foreach (CueKind::cases() as $kind) {
                foreach ($cues->where('kind', $kind)->values() as $index => $cue) {
                    Cue::query()->whereKey($cue->id)->update(['number' => $index + 1, 'suffix' => '']);
                }
            }
        });
    }

    /**
     * @param  list<string>  $taken
     */
    private static function suffix(array $taken): string
    {
        if ($taken === []) {
            return '';
        }

        usort($taken, fn (string $a, string $b) => [strlen($a), $a] <=> [strlen($b), $b]);
        $last = $taken[count($taken) - 1];

        return $last === '' ? 'a' : str_increment($last);
    }
}
