<?php

namespace App\Http\Controllers;

use App\Models\Idea;
use App\Models\IdeaUse;
use App\Models\Production;
use App\Support\IdeaUses;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IdeaUseController extends Controller
{
    /**
     * Hangs the idea on a scene that is there already.
     */
    public function store(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $data = $request->validate(['scene' => ['required', 'integer']]);
        $scene = $production->planScenes()->findOrFail((int) $data['scene']);
        $idea->uses()->firstOrCreate(['usable_type' => 'scene', 'usable_id' => $scene->id]);

        return back();
    }

    /**
     * Only the reference; what it points at stays.
     */
    public function destroy(Production $production, Idea $idea, IdeaUse $use): RedirectResponse
    {
        $use->delete();

        return back();
    }

    public function undo(Production $production, Idea $idea, IdeaUse $use): RedirectResponse
    {
        IdeaUses::undo($production, $use);

        return back();
    }
}
