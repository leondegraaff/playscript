<?php

namespace App\Http\Controllers;

use App\Models\Display;
use App\Support\DisplayPairing;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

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
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function state(Display $display): array
    {
        return [
            'title' => $display->production->title ?? $display->production->name,
            'view' => $display->view->value,
        ];
    }
}
