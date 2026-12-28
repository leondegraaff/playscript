<?php

namespace App\Http\Controllers;

use App\Actions\ConfirmCasting;
use App\Models\Production;
use App\Support\CastingFit;
use App\Support\CastingPlan;
use App\Support\LostLooks;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Who gets which role, on paper. Nobody hears or sees anything of it until it
 * is confirmed.
 */
class CastingDraftController extends Controller
{
    public function index(Request $request, Production $production): Response
    {
        $plan = new CastingPlan($production);
        $fit = new CastingFit($production, $plan);
        $chosen = $plan->places->get($request->string('role')->value()) ?? $plan->places->first();

        return Inertia::render('productions/casting', [
            'roles' => $fit->roles(),
            'round' => $fit->round?->only('id', 'title'),
            'chosen' => $chosen['key'] ?? null,
            'changes' => $plan->changes()->map(fn (array $place) => [
                'role' => $place['name'],
                'from' => $plan->members->get($place['was'])?->display_name,
                'to' => $plan->members->get($place['member_id'])?->display_name,
            ])->values(),
            'fingerprint' => $plan->fingerprint(),
            'lostLooks' => LostLooks::of($plan),
            'candidates' => $chosen === null ? [] : $fit->candidates($chosen['key']),
        ]);
    }

    public function update(Request $request, Production $production): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', 'string'],
            'production_member_id' => ['nullable', 'integer', Rule::exists('production_members', 'id')->where('production_id', $production->id)],
        ]);

        DB::transaction(function () use ($production, $data): void {
            $production->lock();
            (new CastingPlan($production))->give($data['role'], isset($data['production_member_id']) ? (int) $data['production_member_id'] : null);
        });

        return back();
    }

    public function confirm(Request $request, Production $production, ConfirmCasting $confirm): RedirectResponse
    {
        $data = $request->validate(['seen' => ['required', 'string'], 'accept_looks' => ['boolean']]);
        $confirm->handle($production, $data['seen'], (bool) ($data['accept_looks'] ?? false), $request->user()?->id);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.casting_confirmed')]);

        return back();
    }

    /** Back to the casting that counts. */
    public function destroy(Production $production): RedirectResponse
    {
        $production->castingDrafts()->delete();

        return back();
    }
}
