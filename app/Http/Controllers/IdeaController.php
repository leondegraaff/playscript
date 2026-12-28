<?php

namespace App\Http\Controllers;

use App\Models\Idea;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\IdeaBoard;
use App\Support\Photos;
use App\Support\ScriptTab;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * The board with ideas. Only for whoever writes; see ProductionPolicy::seePlan().
 */
class IdeaController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        ScriptTab::Ideas->remember($request, $production);

        return Inertia::render('productions/ideas', IdeaBoard::toArray($production, $this->member($request, $production)));
    }

    /**
     * From the one field above the board. An address on its own is a link.
     */
    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'text' => ['required_without:photo', 'nullable', 'string', 'max:5000'],
            'photo' => ['sometimes', ...Photos::RULES],
        ]);
        $text = $data['text'] ?? null;
        $isLink = $text !== null && strlen($text) <= 2000 && preg_match('~^https?://\S+$~iu', $text) === 1;
        /** @var UploadedFile|null $photo */
        $photo = $request->file('photo');

        IdeaBoard::add($production, $this->member($request, $production), [
            'text' => $isLink ? null : $text,
            'url' => $isLink ? $text : null,
            'photo_path' => $photo?->store("productions/{$production->id}/ideas"),
        ]);

        return back();
    }

    public function update(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $data = $request->validate([
            'text' => ['nullable', 'string', 'max:5000'],
            'url' => ['nullable', 'string', 'url:http,https', 'max:2000'],
        ]);
        $idea->fill(['text' => $data['text'] ?? null, 'url' => $data['url'] ?? null]);
        $this->ensureFilled($idea, 'text');
        $idea->save();

        return back();
    }

    public function move(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $data = $request->validate([
            'stack_id' => ['nullable', 'integer', Rule::exists('idea_stacks', 'id')->where('production_id', $production->id)],
            'is_parked' => ['required', 'boolean'],
            'before' => ['nullable', 'integer'],
        ]);

        IdeaBoard::move(
            $production,
            $idea,
            isset($data['stack_id']) ? (int) $data['stack_id'] : null,
            (bool) $data['is_parked'],
            isset($data['before']) ? (int) $data['before'] : null,
        );

        return back();
    }

    public function destroy(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        abort_unless($this->member($request, $production)->canRemoveIdea($idea), 403);
        $idea->delete();

        return back();
    }

    public function photo(Production $production, Idea $idea): StreamedResponse
    {
        return Photos::response($idea->photo_path);
    }

    public function storePhoto(Request $request, Production $production, Idea $idea): RedirectResponse
    {
        $request->validate(['photo' => Photos::RULES]);
        $old = $idea->photo_path;
        /** @var UploadedFile $photo */
        $photo = $request->file('photo');
        $idea->update(['photo_path' => $photo->store("productions/{$production->id}/ideas")]);
        Photos::delete($old);

        return back();
    }

    public function destroyPhoto(Production $production, Idea $idea): RedirectResponse
    {
        $old = $idea->photo_path;
        $idea->photo_path = null;
        $this->ensureFilled($idea, 'photo');
        $idea->save();
        Photos::delete($old);

        return back();
    }

    /**
     * A card has words, a link or a photo.
     */
    private function ensureFilled(Idea $idea, string $field): void
    {
        if ($idea->text === null && $idea->url === null && $idea->photo_path === null) {
            throw ValidationException::withMessages([$field => __('messages.idea_empty')]);
        }
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
