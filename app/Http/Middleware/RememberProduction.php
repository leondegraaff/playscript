<?php

namespace App\Http\Middleware;

use App\Models\Production;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps the navigation of the last visited production on pages outside of it.
 */
class RememberProduction
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $production = $request->route('production');

        if ($production instanceof Production) {
            $request->session()->put('production_id', $production->id);
        }

        return $next($request);
    }
}
