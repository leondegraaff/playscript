<?php

namespace App\Http\Controllers;

use App\Enums\ApplicationStatus;
use App\Models\Production;
use Illuminate\Http\RedirectResponse;

/**
 * After the last performance: nobody records any more, and what is there stays.
 */
class ProductionClosureController extends Controller
{
    public function store(Production $production): RedirectResponse
    {
        // Closing twice does not move the day.
        $production->forceFill(['closed_at' => $production->closed_at ?? now()])->save();
        // Nobody decides about these any more.
        $production->applications()->where('status', ApplicationStatus::Open)->delete();

        return back();
    }

    public function destroy(Production $production): RedirectResponse
    {
        $production->forceFill(['closed_at' => null])->save();

        return back();
    }
}
