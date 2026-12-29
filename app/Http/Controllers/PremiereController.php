<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Support\Premiere;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Whether the deadlines go along with a premiere on another day.
 */
class PremiereController extends Controller
{
    public function update(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d'],
            'moves' => ['required', 'boolean'],
        ]);
        Premiere::follow($production, $data['from'], $data['to'], (bool) $data['moves']);

        return back();
    }
}
