<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\ApplicationStatus;
use App\Models\ProductionMember;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class InvitationController extends Controller
{
    public function show(Request $request, string $token): Response|RedirectResponse
    {
        $member = ProductionMember::query()->with('production')->where('invite_token', $token)->firstOrFail();

        if ($request->user() === null) {
            redirect()->setIntendedUrl($request->url());
        } elseif ($member->production->memberFor($request->user()) !== null) {
            return $this->alreadyMember($member);
        }

        return Inertia::render('auth/invitation', [
            'token' => $token,
            'production' => $member->production->name,
            'displayName' => $member->display_name,
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    /**
     * Join with the current account, or create one first.
     */
    public function accept(Request $request, CreateNewUser $createNewUser, string $token): RedirectResponse
    {
        $isGuest = $request->user() === null;

        /** @var array{ProductionMember, User}|ProductionMember $result */
        $result = DB::transaction(function () use ($request, $createNewUser, $token): array|ProductionMember {
            $member = ProductionMember::query()
                ->with('production')
                ->where('invite_token', $token)
                ->lockForUpdate()
                ->firstOrFail();

            $user = $request->user() ?? $createNewUser->create($request->only([
                'name', 'email', 'password', 'password_confirmation',
            ]));

            $member->production->lock();

            if ($member->production->memberFor($user) !== null) {
                return $member;
            }

            $member->user()->associate($user);
            $member->invite_token = null;
            $member->save();
            // Whoever also used the link for the group is in now.
            $member->production->applications()->where('user_id', $user->id)
                ->update(['status' => ApplicationStatus::Admitted, 'production_member_id' => $member->id, 'decided_at' => now()]);

            return [$member, $user];
        });

        if ($result instanceof ProductionMember) {
            return $this->alreadyMember($result);
        }

        [$member, $user] = $result;

        if ($isGuest) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $request->session()->forget('url.intended');

        return to_route('productions.show', $member->production);
    }

    private function alreadyMember(ProductionMember $member): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'info', 'message' => __('messages.already_member')]);

        return to_route('productions.show', $member->production);
    }
}
