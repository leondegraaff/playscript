<?php

namespace App\Http\Controllers;

use App\Enums\Language;
use App\Jobs\MakeVoiceClips;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * The language of the script: what is printed and which voice reads it.
 */
class ProductionLanguageController extends Controller
{
    public function update(Request $request, Production $production): RedirectResponse
    {
        $production->update($request->validate(['language' => ['required', Rule::enum(Language::class)]]));
        MakeVoiceClips::forScenes(...$production->scenes()->pluck('id')->all());

        return back();
    }
}
