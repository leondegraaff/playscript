<?php

namespace App\Http\Controllers;

use App\Jobs\SendIdeaReplies;
use App\Models\Idea;
use App\Models\IdeaReply;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class IdeaReplyController extends Controller
{
    private const BODY = ['required', 'string', 'max:2000'];

    public function store(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $data = $request->validate(['body' => self::BODY]);
        $member = $this->member($request, $production);
        $reply = $idea->replies()->create([...$data, 'production_member_id' => $member->id, 'author' => $member->display_name]);
        SendIdeaReplies::after($reply);

        return back();
    }

    /**
     * Nobody puts words in the mouth of someone else, not even an admin.
     */
    public function update(Request $request, Production $production, Idea $idea, IdeaReply $reply): RedirectResponse
    {
        abort_if($reply->production_member_id !== $this->member($request, $production)->id, 403);
        $reply->update($request->validate(['body' => self::BODY]));

        return back();
    }

    public function destroy(Request $request, Production $production, Idea $idea, IdeaReply $reply): RedirectResponse
    {
        abort_unless($this->member($request, $production)->canRemoveReply($reply), 403);
        $reply->delete();

        return back();
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
