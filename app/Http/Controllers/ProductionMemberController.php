<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Http\Requests\Productions\MemberRequest;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\ProductionInvitation;
use App\Support\LookFiles;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProductionMemberController extends Controller
{
    public function index(Production $production): Response
    {
        return Inertia::render('productions/members', [
            'members' => $production->members()
                ->with('user')
                ->orderBy('display_name')
                ->get()
                ->map(fn (ProductionMember $member) => [
                    'id' => $member->id,
                    'display_name' => $member->display_name,
                    'role' => $member->role->value,
                    'department' => $member->department?->value,
                    'is_department_head' => $member->is_department_head,
                    'email' => $member->user?->email,
                    'has_account' => $member->user_id !== null,
                    'invite_url' => $member->inviteUrl(),
                ]),
        ]);
    }

    public function store(MemberRequest $request, Production $production, SyncAttendees $attendees): RedirectResponse
    {
        $member = new ProductionMember($request->memberAttributes());
        $member->renewInvite();
        $production->members()->save($member);
        $attendees->upcoming($production);

        $email = $request->validated('email');

        if ($email !== null) {
            Notification::route('mail', $email)->notify(new ProductionInvitation($member));
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __($email === null ? 'messages.member_added' : 'messages.member_invited'),
        ]);

        return back();
    }

    public function update(MemberRequest $request, Production $production, ProductionMember $member, SyncAttendees $attendees): RedirectResponse
    {
        DB::transaction(function () use ($request, $production, $member): void {
            $production->lock();
            $member->fill($request->memberAttributes());

            if (! $member->role->canManageMembers()) {
                $this->ensureManagerRemains($production, $member, 'role');
            }

            $member->save();
        });
        $attendees->upcoming($production);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.member_updated')]);

        return $this->backToMembers($production);
    }

    public function destroy(Production $production, ProductionMember $member): RedirectResponse
    {
        LookFiles::during($production, fn () => DB::transaction(function () use ($production, $member): void {
            $production->lock();
            $this->ensureManagerRemains($production, $member, 'member');
            $member->deleteRecordings();
            $member->delete();
        }));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.member_removed')]);

        return $this->backToMembers($production);
    }

    /**
     * A new link makes the previous one useless.
     */
    public function renewInvite(Production $production, ProductionMember $member): RedirectResponse
    {
        abort_if($member->user_id !== null, 409);

        $member->renewInvite();
        $member->save();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.invite_renewed')]);

        return back();
    }

    /**
     * Two managers removing each other at the same time wait in line because
     * of the lock on the production.
     */
    private function ensureManagerRemains(Production $production, ProductionMember $member, string $field): void
    {
        if ($member->user_id !== null && ! $production->hasOtherManager($member)) {
            throw ValidationException::withMessages([$field => __('messages.last_manager')]);
        }
    }

    /**
     * Someone who changed or removed themselves may no longer see the list.
     */
    private function backToMembers(Production $production): RedirectResponse
    {
        return request()->user()->can('manageMembers', $production)
            ? to_route('productions.members.index', $production)
            : to_route('home');
    }
}
