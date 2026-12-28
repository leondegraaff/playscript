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

        return Inertia::render('display/show', [
            'display' => $this->state($display),
            // The state is asked for more often than what is on the pages.
            'content' => fn () => $this->content($display),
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
            'page_count' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        // The remote may have changed it in the meantime.
        if ($display->view === DisplayView::from($data['view'])) {
            $display->page_count = (int) $data['page_count'];
            $display->turnTo($display->page);
            $display->save();
        }

        return to_route('display.show');
    }

    public function photo(Request $request, int $idea): StreamedResponse
    {
        $display = DisplayPairing::current($request) ?? abort(404);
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
        return [
            'title' => $display->production->title ?? $display->production->name,
            ...$display->only('page', 'page_count'),
            'view' => $display->view->value,
        ];
    }
}
