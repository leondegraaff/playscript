<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\LoginLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Login with a link by e-mail, next to the password.
 */
class LoginLinkController extends Controller
{
    public const EXPIRES_IN_MINUTES = 15;

    public function create(Request $request): Response
    {
        return Inertia::render('auth/login-link', [
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * The answer is the same for unknown addresses, so that nobody can find
     * out who has an account.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'string', 'email']]);

        $user = User::query()->where('email', Str::lower($request->string('email')->value()))->first();

        if ($user !== null) {
            $token = Str::random(64);
            Cache::put($this->cacheKey($token), $user->id, now()->addMinutes(self::EXPIRES_IN_MINUTES));
            $user->notify(new LoginLink($token));
        }

        return back()->with('status', __('messages.login_link_sent'));
    }

    /**
     * Opening the link does not log in yet: mail scanners open links too, and
     * a link works only once.
     */
    public function show(string $token): Response
    {
        return Inertia::render('auth/login-link-confirm', [
            'token' => $token,
            'valid' => Cache::has($this->cacheKey($token)),
        ]);
    }

    public function login(Request $request, string $token): RedirectResponse
    {
        $user = User::query()->whereKey(Cache::pull($this->cacheKey($token)))->first();

        if ($user === null) {
            throw ValidationException::withMessages(['token' => __('messages.login_link_invalid')]);
        }

        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => false]);

            return to_route('two-factor.login');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    private function cacheKey(string $token): string
    {
        return 'login-link:'.hash('sha256', $token);
    }
}
