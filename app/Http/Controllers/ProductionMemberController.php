<?php

namespace App\Http\Controllers;

use App\Actions\SyncAttendees;
use App\Http\Requests\Productions\MemberRequest;
use App\Models\Production;
use App\Models\ProductionMember;
use App\Notifications\ProductionInvitation;
use App\Support\Job;
use App\Support\LookFiles;
use App\Support\QrCode;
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
        $link = $production->joinLink;

        return Inertia::render('productions/members', [
            'customRoles' => $production->customRoles()->get(['id', 'name']),
            'jobs' => Job::toList(Job::options($production)),
            'joinLink' => $link === null ? null : [
                'url' => $link->url(),
                'until' => $link->until,
                'is_open' => $link->isOpen(),
                'options' => array_keys($link->jobs()),
                'qr' => QrCode::of($link->url()),
            ],
            'members' => $production->members()
                ->with('user')
                ->orderBy('display_name')
                ->get()
                ->map(fn (ProductionMember $member) => [
                    'id' => $member->id,
                    'display_name' => $member->display_name,
                    ...$member->rolesToArray(),
                    'email' => $member->user?->email,
                    'has_account' => $member->user_id !== null,
                    'invite_url' => $member->inviteUrl(),
                ]),
        ]);
    }

    public function store(MemberRequest $request, Production $production, SyncAttendees $attendees): RedirectResponse
    {
        $member = DB::transaction(function () use ($request, $production): ProductionMember {
            $member = new ProductionMember($request->safe()->only('display_name'));
            $member->renewInvite();
            $production->members()->save($member);
            $member->setRoles(...$request->roles());

            return $member;
        });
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
            $member->update($request->safe()->only('display_name'));
            $member->setRoles(...$request->roles());

            if (! $member->canManageMembers()) {
                $this->ensureManagerRemains($production, $member, 'roles');
            }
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
