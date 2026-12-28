<?php

namespace App\Http\Controllers\Settings;

use App\Enums\Appearance;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AppearanceController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('settings/appearance');
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(['appearance' => ['required', Rule::enum(Appearance::class)]]);

        $request->user()->forceFill($validated)->save();

        return back();
    }
}
