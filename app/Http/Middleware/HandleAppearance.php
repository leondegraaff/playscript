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
        $cookie = $request->cookie('appearance');

        View::share('appearance', $request->user()->appearance
            ?? Appearance::tryFrom(is_string($cookie) ? $cookie : '')
            ?? Appearance::System);

        return $next($request);
    }
}
