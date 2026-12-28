<?php

namespace App\Http\Controllers;

use App\Models\Production;
use App\Models\ScenePart;
use App\Support\CueSync;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RunningOrderController extends Controller
{
    /**
     * Takes the complete new order, with the parts inside each scene. An order
     * that misses something was made from an old screen and is refused.
     */
    public function update(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'items' => ['present', 'array'],
            'items.*.id' => ['required', 'integer'],
            'items.*.parts' => ['array'],
            'items.*.parts.*' => ['integer'],
        ]);

        $itemIds = array_map(intval(...), array_column($data['items'], 'id'));

        DB::transaction(function () use ($production, $data, $itemIds): void {
            $production->lock();

            $items = $production->runningOrder()->get()->keyBy('id');
            $this->ensureComplete($items->keys()->all(), $itemIds);

            foreach ($itemIds as $position => $id) {
                $items[$id]->update(['position' => $position]);
            }

            foreach ($data['items'] as $row) {
                $item = $items[(int) $row['id']];

                if ($item->item_type !== 'scene' || ! isset($row['parts'])) {
                    continue;
                }

                $partIds = array_map(intval(...), $row['parts']);
                $parts = ScenePart::query()->where('scene_id', $item->item_id)->get()->keyBy('id');
                $this->ensureComplete($parts->keys()->all(), $partIds);

                foreach ($partIds as $position => $id) {
                    $parts[$id]->update(['position' => $position]);
                }
            }

            CueSync::sync($production);
        });

        return back();
    }

    /**
     * @param  array<int, int|string>  $expected
     * @param  array<int, int>  $given
     */
    private function ensureComplete(array $expected, array $given): void
    {
        sort($expected);
        sort($given);

        if ($expected !== $given) {
            throw ValidationException::withMessages(['items' => __('messages.running_order_changed')]);
        }
    }
}
