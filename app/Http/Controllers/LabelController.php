<?php

namespace App\Http\Controllers;

use App\Enums\ItemKind;
use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\StorageSpot;
use App\Support\InventoryView;
use App\Support\LabelLayout;
use App\Support\Paper;
use App\Support\QrCode;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Collection;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Labels for items and for the spots where they are kept.
 */
class LabelController extends Controller
{
    /** In one go. */
    private const MOST = 1000;

    /** What to print, and on what. */
    public function index(Request $request, Inventory $inventory): Response
    {
        $data = $request->validate([
            'items' => ['nullable', 'string', 'regex:/^\d+(,\d+){0,499}$/'],
            'place' => ['nullable', 'integer'],
        ]);
        $lines = isset($data['place'])
            ? ($inventory->places()->with('spots')->find((int) $data['place'])->spots ?? collect())
                ->map(fn (StorageSpot $spot) => ['key' => "s{$spot->id}", 'name' => $spot->name, 'detail' => null, 'kind' => 'spot', 'quantity' => 1])
            : $inventory->items()->whereKey(explode(',', $data['items'] ?? ''))->get()
                ->map(fn (InventoryItem $item) => ['key' => "i{$item->id}", 'name' => $item->name, 'detail' => $item->measures(), 'kind' => $item->kind->value, 'quantity' => $item->quantity]);

        return Inertia::render('inventories/labels', [
            'inventory' => InventoryView::head($inventory, $request->user(), InventoryController::here($request, $inventory)),
            'lines' => $lines->values(),
            'formats' => LabelLayout::options($inventory),
            'has_owner' => $inventory->owner_name !== null,
        ]);
    }

    /** On paper; without labels it is a sheet to try the measures with. */
    public function print(Request $request, Inventory $inventory): HttpResponse
    {
        $data = $request->validate([
            'format' => ['required', 'string', 'max:20'],
            'labels' => ['nullable', 'string', 'regex:/^[is]\d+:\d{1,4}(,[is]\d+:\d{1,4}){0,499}$/'],
            'start' => ['nullable', 'integer', 'min:1'],
        ]);
        $layout = LabelLayout::find($inventory, $data['format']) ?? abort(404);
        $isTest = ! isset($data['labels']);
        $labels = $isTest ? array_fill(0, $layout->perPage(), null) : $this->labels($inventory, $data['labels']);
        // Places on the first sheet that are used already.
        $skip = $isTest ? 0 : min((int) ($data['start'] ?? 1), $layout->perPage()) - 1;
        $pages = [];

        foreach ($labels as $number => $label) {
            $pages[intdiv($skip + $number, $layout->perPage())][($skip + $number) % $layout->perPage()] = $label;
        }

        $isPdf = $request->routeIs('inventories.labels.pdf');
        $html = view('print.labels', [
            'title' => __('print.labels'),
            'owner' => $inventory->name,
            'group' => $inventory->owner(),
            'layout' => $layout,
            'pages' => $pages,
            // Stickers are cut already.
            'isCut' => $isTest || isset(LabelLayout::standard()[$data['format']]),
            'backUrl' => route('inventories.show', $inventory),
            'styles' => Paper::styles(),
            'pdfUrl' => $isPdf ? null : route('inventories.labels.pdf', [$inventory, ...$data]),
        ])->render();

        return $isPdf ? Paper::download($html, __('print.labels')) : response($html);
    }

    /**
     * Each label as often as asked, in the order of the question.
     *
     * @return list<array{name: string, size: string|null, detail: string|null, carry: string|null, code: array{size: int, path: string}}>
     */
    private function labels(Inventory $inventory, string $asked): array
    {
        $counts = (new Collection(explode(',', $asked)))->mapWithKeys(function (string $part): array {
            [$key, $count] = explode(':', $part);

            return [$key => (int) $count];
        });
        abort_if($counts->sum() > self::MOST, 422, (string) __('messages.label_too_many', ['count' => self::MOST]));
        $ids = fn (string $type) => $counts->keys()->filter(fn (string $key) => $key[0] === $type)->map(fn (string $key) => (int) substr($key, 1));
        $items = $inventory->items()->whereKey($ids('i'))->get()->toBase()->mapWithKeys(fn (InventoryItem $item) => ["i{$item->id}" => [
            'name' => $item->name,
            // Whoever looks for clothing looks for the size first.
            'size' => $item->kind === ItemKind::Clothing ? $item->size : null,
            'detail' => $item->kind === ItemKind::Clothing ? null : $item->measures(),
            'carry' => $item->transport,
            'code' => QrCode::of(route('labels.show', $item->code)),
        ]]);
        $spots = $inventory->spots()->whereKey($ids('s'))->with('place')->get()->toBase()->mapWithKeys(fn (StorageSpot $spot) => ["s{$spot->id}" => [
            'name' => $spot->name,
            'size' => null,
            'detail' => $spot->place->name,
            'carry' => null,
            'code' => QrCode::of(route('inventories.spots.show', [$inventory, $spot])),
        ]]);
        $all = $items->union($spots);

        return array_values($counts->flatMap(fn (int $count, string $key) => $all->has($key) ? array_fill(0, $count, $all[$key]) : [])->all());
    }
}
