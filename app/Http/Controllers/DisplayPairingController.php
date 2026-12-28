<?php

namespace App\Http\Controllers;

use App\Models\ProductionMember;
use App\Support\DisplayPairing;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Where the QR code on a large screen leads to. Opening it links nothing yet:
 * someone may have been sent the code of a screen that is somewhere else.
 */
class DisplayPairingController extends Controller
{
    public function show(Request $request, string $code): Response
    {
        $members = ProductionMember::query()
            ->with('production')
            ->where('user_id', $request->user()->id)
            ->get()
            ->filter(fn (ProductionMember $member) => $member->role->canEditScript())
            ->sortBy('production.name');
        abort_if($members->isEmpty(), 404);

        return Inertia::render('auth/pair-display', [
            'code' => Str::upper($code),
            'valid' => DisplayPairing::isWaiting($code),
            'writable' => $members->map(fn (ProductionMember $member) => $member->production->only('slug', 'name', 'title'))->values(),
            'current' => $members->firstWhere('production_id', $request->session()->get('production_id'))?->production->slug,
        ]);
    }
}
