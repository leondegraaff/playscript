<?php

namespace App\Http\Controllers;

use App\Models\Inventory;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Support\InventoryTransport;
use App\Support\LocalClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Lent to somebody who needs no account, and to no production.
 */
class InventoryLoanController extends Controller
{
    public function store(Request $request, Inventory $inventory, InventoryItem $item): RedirectResponse
    {
        abort_if($item->removed_at !== null, 404);
        $item->loans()->create([
            ...$request->validate(self::rules($item)),
            'lent_by' => $request->user()->id,
        ]);

        return back();
    }

    /** They keep it longer, or got another number. */
    public function update(Request $request, Inventory $inventory, InventoryLoan $loan): RedirectResponse
    {
        abort_if($loan->returned_at !== null, 404);
        $rules = self::rules($loan->item);

        // A day that is over may stay what it was.
        if ($request->input('return_by') === $loan->day()) {
            $rules['return_by'] = ['nullable'];
        }

        $loan->update($request->validate($rules));

        return back();
    }

    public function returned(Request $request, Inventory $inventory, InventoryLoan $loan): RedirectResponse
    {
        InventoryTransport::bringBack($loan, $request->user(), $request->validate(InventoryTransport::rules($loan, $request)));

        return back();
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(InventoryItem $item): array
    {
        return [
            'quantity' => ['required', 'integer', 'min:1', "max:{$item->quantity}"],
            'borrower_name' => ['required', 'string', 'max:100'],
            'borrower_phone' => ['nullable', 'string', 'max:50'],
            'return_by' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:'.LocalClock::today()],
        ];
    }
}
