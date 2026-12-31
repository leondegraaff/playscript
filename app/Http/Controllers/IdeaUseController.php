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
     * Hangs the idea on a scene or a character that is there already.
     */
    public function store(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $data = $request->validate([
            'scene' => ['required_without:character', 'integer'],
            'character' => ['required_without:scene', 'integer'],
        ]);
        $thing = isset($data['scene'])
            ? $production->planScenes()->findOrFail((int) $data['scene'])
            : $production->characters()->findOrFail((int) $data['character']);
        $idea->uses()->firstOrCreate(['usable_type' => IdeaUses::typeOf($thing), 'usable_id' => $thing->getKey()]);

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
