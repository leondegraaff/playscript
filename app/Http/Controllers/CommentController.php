<?php

namespace App\Http\Controllers;

use App\Enums\Department;
use App\Models\Comment;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Models\Scene;
use App\Notifications\CommentReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Everyone in the production reads and writes comments; see the policy.
 */
class CommentController extends Controller
{
    public function store(Request $request, Production $production, Scene $scene): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'parent_id' => ['nullable', 'integer', Rule::exists('comments', 'id')->where('scene_id', $scene->id)->whereNull('parent_id')],
            'block_uid' => ['required_without:parent_id', 'nullable', 'uuid'],
            'quote' => ['nullable', 'string', 'max:2000'],
            'quote_start' => ['nullable', 'integer', 'min:0'],
            'mark_id' => ['nullable', 'uuid'],
        ]);

        /** @var ProductionMember $member */
        $member = $production->memberFor($request->user());
        $parent = match (true) {
            isset($data['parent_id']) => $scene->comments()->findOrFail((int) $data['parent_id']),
            // Someone else may just have been first to write at this question.
            isset($data['mark_id']) => $scene->comments()->whereNull('parent_id')->firstWhere('mark_id', $data['mark_id']),
            default => null,
        };

        $comment = $scene->comments()->create([
            'body' => $data['body'],
            'parent_id' => $parent?->id,
            'block_uid' => $parent->block_uid ?? $data['block_uid'],
            'quote' => $parent === null ? $data['quote'] ?? null : null,
            'quote_start' => $parent === null ? $data['quote_start'] ?? null : null,
            'mark_id' => $parent === null ? $data['mark_id'] ?? null : null,
            'production_member_id' => $member->id,
            'author' => $member->display_name,
        ]);

        // An answer to a closed conversation opens it again.
        $parent?->update(['resolved_at' => null]);
        $scene->increment('comments_version');

        if ($parent !== null) {
            $this->tellOthers($production, $comment, $parent);
        }

        return back();
    }

    /**
     * Everyone who wrote in the conversation.
     */
    private function tellOthers(Production $production, Comment $comment, Comment $parent): void
    {
        $production->members()
            ->whereKey($parent->replies()->pluck('production_member_id')->push($parent->production_member_id)->filter()->unique())
            ->whereKeyNot($comment->production_member_id)
            ->with('user')
            ->get()
            ->each(fn (ProductionMember $member) => (new CommentReply($member, $comment))->send());
    }

    /**
     * Resolves, reopens or forwards a conversation.
     */
    public function update(Request $request, Production $production, Scene $scene, Comment $comment): RedirectResponse
    {
        abort_if($comment->parent_id !== null, 404);

        $data = $request->validate([
            'resolved' => ['sometimes', 'boolean'],
            'department' => ['sometimes', 'nullable', Rule::enum(Department::class)],
        ]);

        if (array_key_exists('resolved', $data)) {
            $comment->update(['resolved_at' => $data['resolved'] ? now() : null]);
        }

        if (array_key_exists('department', $data)) {
            $comment->update(['department' => $data['department']]);
        }

        $scene->increment('comments_version');

        return back();
    }
}
