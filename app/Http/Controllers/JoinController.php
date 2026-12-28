<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\CreateNewUser;
use App\Enums\ApplicationStatus;
use App\Http\Requests\Productions\ApplicationRequest;
use App\Models\Application;
use App\Models\JoinLink;
use App\Models\Production;
use App\Models\User;
use App\Support\Job;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What the link for the whole group opens. Without a link that works there is
 * nothing to read here, not even the name of the production.
 */
class JoinController extends Controller
{
    public function show(Request $request, string $token): Response|RedirectResponse
    {
        $link = JoinLink::findOpen($token);

        if ($link === null) {
            return Inertia::render('auth/join', ['production' => null]);
        }

        if ($request->user() === null) {
            redirect()->setIntendedUrl($request->url());
        } elseif (($elsewhere = $this->elsewhere($link->production, $request->user())) !== null) {
            return $elsewhere;
        }

        return Inertia::render('auth/join', [
            'token' => $token,
            'production' => $link->production->only('name', 'title'),
            'jobs' => Job::toList($link->jobs()),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
        ]);
    }

    public function store(Request $request, CreateNewUser $createNewUser, string $token): RedirectResponse
    {
        $link = JoinLink::findOpen($token);

        if ($link === null) {
            return to_route('join.show', $token);
        }

        if ($request->user() !== null && ($elsewhere = $this->elsewhere($link->production, $request->user())) !== null) {
            return $elsewhere;
        }

        /** @var array{choices: list<string>, part_size?: string|null, note?: string|null} $data */
        $data = $request->validate(ApplicationRequest::rules($link->jobs()));

        [$user, $application] = DB::transaction(function () use ($request, $createNewUser, $link, $data): array {
            $link->production->lock();
            $user = $request->user() ?? $createNewUser->create($request->only(['name', 'email', 'password', 'password_confirmation']));

            $application = $this->of($link->production, $user) ?? new Application;
            $application->production()->associate($link->production);
            $application->user()->associate($user);
            $application->ask($data);

            return [$user, $application];
        });

        if ($request->user() === null) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        $request->session()->forget('url.intended');

        return to_route('applications.show', $application);
    }

    /**
     * Someone who is in, or already asked, has no use for the form.
     */
    private function elsewhere(Production $production, User $user): ?RedirectResponse
    {
        if ($production->memberFor($user) !== null) {
            return to_route('productions.show', $production);
        }

        $application = $this->of($production, $user);

        return $application === null || $application->status === ApplicationStatus::Withdrawn
            ? null
            : to_route('applications.show', $application);
    }

    private function of(Production $production, User $user): ?Application
    {
        return $production->applications()->where('user_id', $user->id)->first();
    }
}
