<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Always about the note of whoever asks: nobody changes that of another.
 */
class CharacterNoteController extends Controller
{
    public function update(Request $request, Production $production, Character $character): RedirectResponse
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        abort_unless($character->castings()->where('production_member_id', $member->id)->exists(), 404);
        abort_if($production->closed_at !== null, 403);

        $data = $request->validate(['body' => ['required', 'string', 'max:10000']]);
        $character->notes()->updateOrCreate(['production_member_id' => $member->id], $data);

        return back();
    }

    /** Also without the role any more, and when the production is closed. */
    public function destroy(Request $request, Production $production, Character $character): RedirectResponse
    {
        $member = $production->memberFor($request->user()) ?? abort(404);
        $character->notes()->where('production_member_id', $member->id)->delete();

        return back();
    }
}
