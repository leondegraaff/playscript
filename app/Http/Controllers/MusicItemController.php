<?php

namespace App\Http\Controllers;

use App\Models\MusicItem;
use App\Models\Production;
use App\Support\CueSync;
use App\Support\RunningOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class MusicItemController extends Controller
{
    /** Up to two hours. */
    private const DURATION = ['nullable', 'integer', 'min:1', 'max:7200'];

    public function store(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'duration_seconds' => self::DURATION,
            'after' => ['nullable', 'integer'],
        ]);

        DB::transaction(function () use ($production, $data): void {
            $production->lock();
            $item = $production->musicItems()->create(Arr::except($data, 'after'));
            RunningOrder::insert($production, $item, isset($data['after']) ? (int) $data['after'] : null);
            CueSync::sync($production);
        });

        return back();
    }

    public function update(Request $request, Production $production, MusicItem $musicItem): RedirectResponse
    {
        $musicItem->update($request->validate(['title' => ['required', 'string', 'max:255'], 'duration_seconds' => self::DURATION]));
        CueSync::sync($production);

        return back();
    }

    public function destroy(Production $production, MusicItem $musicItem): RedirectResponse
    {
        DB::transaction(function () use ($production, $musicItem): void {
            RunningOrder::remove($production, $musicItem);
            $musicItem->delete();
            CueSync::sync($production);
        });

        return back();
    }
}
