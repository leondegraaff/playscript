<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Models\Casting;
use App\Models\Production;
use App\Support\LookFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CastingController extends Controller
{
    /**
     * Sets who plays a character in a generation; without a member the place
     * becomes free.
     */
    public function update(Request $request, Production $production, SyncAttendees $attendees): RedirectResponse
    {
        $inProduction = fn (string $table) => Rule::exists($table, 'id')->where('production_id', $production->id);

        $data = $request->validate([
            'character_id' => ['required', 'integer', $inProduction('characters')],
            'generation_id' => ['nullable', 'integer', $inProduction('generations')],
            'production_member_id' => ['nullable', 'integer', $inProduction('production_members')],
        ]);

        $place = ['character_id' => $data['character_id'], 'generation_id' => $data['generation_id'] ?? null];
        $member = $data['production_member_id'] ?? null;

        LookFiles::during($production, fn () => DB::transaction(function () use ($production, $place, $member): void {
            $production->lock();

            $member === null
                ? Casting::query()->where($place)->delete()
                : Casting::query()->updateOrCreate($place, ['production_member_id' => $member]);
        }));
        $attendees->upcoming($production);

        return back();
    }
}
