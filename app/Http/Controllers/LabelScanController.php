<?php

namespace App\Http\Controllers;

use App\Actions\CollectFromInventory;
use App\Models\InventoryItem;
use App\Models\InventoryLoan;
use App\Models\InventoryUse;
use App\Models\Production;
use App\Models\User;
use App\Support\InventoryAvailability;
use App\Support\InventoryTransport;
use App\Support\InventoryUndo;
use App\Support\InventoryView;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the label on an item opens. Whoever may not see the inventory reads
 * whose it is, and nothing about the item.
 */
class LabelScanController extends Controller
{
    public function show(Request $request, string $code): Response
    {
        $item = $this->find($code);
        $user = $request->user();

        if ($user === null || ! $item->inventory->isOpenTo($user)) {
            if ($user === null) {
                redirect()->setIntendedUrl($request->url());
            }

            return Inertia::render('auth/label', [
                'owner' => $item->inventory->owner(),
            ]);
        }

        $productions = $this->productions($item, $user);
        $here = InventoryController::here($request, $item->inventory);

        return Inertia::render('inventories/scan', [
            'code' => $item->code,
            'inventory' => InventoryView::head($item->inventory, $user, $here),
            'item' => InventoryView::row($item, new InventoryAvailability([$item], $here)),
            'state_note' => $item->state_note,
            'productions' => $productions->map(fn (Production $production) => [
                ...$production->only('id', 'name'),
                // Chosen before, and still here.
                'waiting' => (int) $item->uses()->where('production_id', $production->id)->whereNull('collected_at')->whereNull('returned_at')->sum('quantity'),
            ])->values(),
            'out' => $this->out($item, $user)->map(fn (InventoryUse|InventoryLoan $out, string $key) => [
                'key' => $key,
                'quantity' => $out->quantity,
                ...($out instanceof InventoryLoan
                    ? ['name' => null, 'loan' => InventoryView::loan($out)]
                    : ['name' => implode(', ', array_filter([$out->production->name, InventoryView::subjectName($out)])), 'loan' => null]),
            ])->values(),
            'done' => InventoryUndo::isPossible($item) && in_array($request->query('done'), ['taken', 'lent', 'back'], true) ? $request->query('done') : null,
        ]);
    }

    public function take(Request $request, CollectFromInventory $collect, string $code): RedirectResponse
    {
        $item = $this->find($code, $request->user());
        abort_if($item->removed_at !== null, 404);
        /** @var User $user */
        $user = $request->user();

        if ($request->validate(['for' => ['required', Rule::in(['production', 'loan'])]])['for'] === 'loan') {
            $data = $request->validate(InventoryLoanController::rules($item));
            InventoryUndo::around($item, fn () => $item->loans()->create([...$data, 'lent_by' => $user->id]));

            return $this->done($item, 'lent');
        }

        $productions = $this->productions($item, $user);
        $data = $request->validate([
            'production_id' => ['required', 'integer', Rule::in($productions->pluck('id'))],
            'quantity' => ['required', 'integer', 'min:1', "max:{$item->quantity}"],
        ]);
        InventoryUndo::around($item, fn () => $collect->handle(
            $productions->firstOrFail('id', (int) $data['production_id']),
            $item,
            (int) $data['quantity'],
            $user,
        ));

        return $this->done($item, 'taken');
    }

    public function back(Request $request, string $code): RedirectResponse
    {
        $item = $this->find($code, $request->user());
        /** @var User $user */
        $user = $request->user();
        $out = $this->out($item, $user)->get((string) $request->string('key'));

        if ($out === null) {
            // Somebody else was first.
            throw ValidationException::withMessages(['key' => __('messages.inventory_already_back')]);
        }

        $data = $request->validate(InventoryTransport::rules($out, $request));
        InventoryUndo::around($item, fn () => InventoryTransport::bringBack($out, $user, $data));

        return $this->done($item, 'back');
    }

    public function undo(Request $request, string $code): RedirectResponse
    {
        $item = $this->find($code, $request->user());

        if (! InventoryUndo::run($item)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => __('messages.inventory_undo_late')]);
        }

        return to_route('labels.show', $item->code);
    }

    /** With somebody: only for whoever may see it. */
    private function find(string $code, ?User $user = null): InventoryItem
    {
        $item = InventoryItem::query()->with(['inventory', 'place', 'spot', 'photos'])->where('code', strtoupper($code))->firstOrFail();
        abort_if($user !== null && ! $item->inventory->isOpenTo($user), 404);

        return $item;
    }

    private function done(InventoryItem $item, string $what): RedirectResponse
    {
        return to_route('labels.show', [$item->code, 'done' => $what]);
    }

    /**
     * The ones somebody may take things for.
     *
     * @return Collection<int, Production>
     */
    private function productions(InventoryItem $item, User $user): Collection
    {
        return $item->inventory->productions()->whereNull('closed_at')->get()->toBase()
            ->filter(fn (Production $production) => $production->memberFor($user)?->canUseInventory($production) === true)
            ->values();
    }

    /**
     * What is away and this person may bring back.
     *
     * @return Collection<string, InventoryUse|InventoryLoan>
     */
    private function out(InventoryItem $item, User $user): Collection
    {
        $uses = $item->uses()->whereNotNull('collected_at')->whereNull('returned_at')->with(['production', 'subject'])->get()->toBase();

        if (! $item->inventory->isManagedBy($user)) {
            $uses = $uses->whereIn('production_id', $this->productions($item, $user)->pluck('id'));
        }

        $out = [];

        foreach ($uses as $use) {
            $out["use-{$use->id}"] = $use;
        }

        foreach ($item->loans()->out()->get() as $loan) {
            $out["loan-{$loan->id}"] = $loan;
        }

        return new Collection($out);
    }
}
