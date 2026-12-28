<?php

namespace App\Http\Controllers;

use App\Enums\DisplayView;
use App\Models\Display;
use App\Support\DisplayPairing;
use App\Support\IdeaBoard;
use App\Support\Photos;
use App\Support\QrCode;
use App\Support\ScenePlan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What the large screen itself asks for. Nobody is logged in here: the key of
 * the screen decides, also when the browser has a user.
 */
class DisplayScreenController extends Controller
{
    /**
     * One address, so that a screen can start with it: it waits with a code,
     * or it shows a production.
     */
    public function show(Request $request): Response
    {
        $display = DisplayPairing::current($request);

        if ($display === null) {
            $code = DisplayPairing::waitingCode($request);

            return Inertia::render('display/waiting', [
                'code' => $code,
                'qr' => fn () => QrCode::of(route('pairing.show', $code)),
            ]);
        }

        $display->dropLostFocus();

        return Inertia::render('display/show', [
            'display' => $this->state($display),
            // The state is asked for more often than what is on the pages.
            'content' => fn () => $display->hidden_at === null ? $this->content($display) : null,
        ]);
    }

    /**
     * Only the screen can measure how much fits on a page.
     */
    public function update(Request $request): RedirectResponse
    {
        $display = DisplayPairing::current($request) ?? abort(404);
        $data = $request->validate([
            'view' => ['required', Rule::enum(DisplayView::class)],
            'focus_id' => ['present', 'nullable', 'integer'],
            'page_count' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $display->measured(
            DisplayView::from($data['view']),
            isset($data['focus_id']) ? (int) $data['focus_id'] : null,
            (int) $data['page_count'],
        );

        return to_route('display.show');
    }

    /**
     * With the keys of a laptop. What was hidden from a phone only comes back
     * from a phone.
     */
    public function choose(Request $request): RedirectResponse
    {
        $display = DisplayPairing::current($request) ?? abort(404);
        $data = $request->validate([
            'view' => ['sometimes', Rule::enum(DisplayView::class)],
            'page' => ['sometimes', 'integer', 'min:0'],
        ]);

        if ($display->hidden_at === null) {
            $display->choose($data);
        }

        return to_route('display.show');
    }

    public function photo(Request $request, int $idea): StreamedResponse
    {
        $display = DisplayPairing::current($request) ?? abort(404);
        abort_if($display->hidden_at !== null, 404);
        $response = Photos::response($display->production->ideas()->whereNull('parked_at')->findOrFail($idea)->photo_path);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * @return array<string, mixed>
     */
    private function content(Display $display): array
    {
        return ['view' => $display->view->value, ...match ($display->view) {
            DisplayView::Ideas => IdeaBoard::forScreen($display->production),
            DisplayView::Plan, DisplayView::Cast => (new ScenePlan($display->production))->forScreen(),
        }];
    }

    /**
     * @return array<string, mixed>
     */
    private function state(Display $display): array
    {
        $isHidden = $display->hidden_at !== null;

        return [
            'title' => $isHidden ? null : $display->production->title ?? $display->production->name,
            // To tell the screens in one room apart.
            'code' => ! $isHidden && $display->production->displays()->count() > 1 ? $display->code : null,
            'is_hidden' => $isHidden,
            ...$display->only('page_count', 'focus_id', 'is_dark'),
            'page' => $display->focus_id === null ? $display->page : $display->focus_page,
            'view' => $display->view->value,
        ];
    }
}
