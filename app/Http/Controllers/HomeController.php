<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Send the user to the last visited production, or the only one.
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $memberships = $request->user()->memberships()->with('production')->get();

        $membership = $memberships->firstWhere('production_id', $request->session()->get('production_id'))
            ?? ($memberships->count() === 1 ? $memberships->first() : null);

        return $membership === null
            ? to_route('productions.index')
            : to_route('productions.show', $membership->production);
    }
}
