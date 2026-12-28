<?php

namespace App\Http\Middleware;

use App\Enums\Appearance;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class HandleAppearance
{
    /**
     * The choice of the user counts; the cookie covers pages before login.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // A large screen gets light or dark from the remote.
        if ($request->routeIs('display.*')) {
            View::share('appearance', Appearance::Light);

            return $next($request);
        }

        $cookie = $request->cookie('appearance');

        View::share('appearance', $request->user()->appearance
            ?? Appearance::tryFrom(is_string($cookie) ? $cookie : '')
            ?? Appearance::System);

        return $next($request);
    }
}
