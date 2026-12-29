<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Http\Middleware\SetLanguage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language of the pages and the mail, also for who is not logged in yet.
 */
class LanguageController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate(['language' => ['required', Rule::enum(Language::class)]]);

        $request->user()?->forceFill($validated)->save();

        return back()->withCookie(cookie()->forever(SetLanguage::COOKIE, $validated['language']));
    }
}
