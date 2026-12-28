<?php

namespace App\Http\Controllers;

use App\Enums\DisplayView;
use App\Models\Display;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Support\DisplayPairing;
use App\Support\IdeaBoard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The large screens of a production, from the phone of a writer.
 */
class DisplayController extends Controller
{
    public function index(Production $production): Response
    {
        return Inertia::render('productions/displays', [
            'displays' => $this->displays($production),
            // To put in the spotlight.
            'board' => fn () => IdeaBoard::forScreen($production),
            'scenes' => fn () => IdeaBoard::scenes($production),
        ]);
    }

    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:20']]);
        $code = (string) preg_replace('/\s+/', '', $data['code']);

        if (DisplayPairing::link($production, $this->member($request, $production), $code) === null) {
            throw ValidationException::withMessages(['code' => __('messages.display_code_invalid')]);
        }

        return to_route('productions.displays.index', $production);
    }

    /**
     * This browser is the screen, on a laptop with a cable.
     */
    public function storeHere(Request $request, Production $production): RedirectResponse
    {
        DisplayPairing::linkHere($request, $production, $this->member($request, $production));

        return back();
    }

    /**
     * Whoever comes last decides; the phones of the others follow.
     */
    public function update(Request $request, Production $production, Display $display): RedirectResponse
    {
        $data = $request->validate([
            'view' => ['sometimes', Rule::enum(DisplayView::class)],
            'page' => ['sometimes', 'integer', 'min:0'],
            'focus_id' => ['sometimes', 'nullable', 'integer'],
            'is_dark' => ['sometimes', 'boolean'],
            'is_hidden' => ['sometimes', 'boolean'],
        ]);
        abort_if(isset($data['focus_id']) && ! $display->has((int) $data['focus_id']), 404);

        $display->choose($data);

        return back();
    }

    public function destroy(Production $production, Display $display): RedirectResponse
    {
        $display->delete();

        return back();
    }

    /**
     * The one that was linked last comes first.
     *
     * @return list<array<string, mixed>>
     */
    private function displays(Production $production): array
    {
        return array_values($production->displays()->with('linker.user')->latest('id')->get()
            ->each(fn (Display $display) => $display->setRelation('production', $production))
            ->filter(fn (Display $display) => $display->isAllowed())
            ->map(fn (Display $display) => [
                ...$display->only('id', 'code', 'page_count', 'focus_id', 'is_dark'),
                'page' => $display->focus_id === null ? $display->page : $display->focus_page,
                'is_hidden' => $display->hidden_at !== null,
                'view' => $display->view->value,
                'linked_by' => $display->linker->display_name,
                'linked_at' => $display->created_at->timezone((string) config('app.local_timezone'))->format('H:i'),
            ])
            ->all());
    }

    private function member(Request $request, Production $production): ProductionMember
    {
        return $production->memberFor($request->user()) ?? abort(404);
    }
}
