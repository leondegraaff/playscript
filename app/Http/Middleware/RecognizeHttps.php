<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * A proxy or tunnel takes care of https and passes the request on over http.
 * Whoever set APP_URL to https has one, so links and redirects to that
 * address are https as well, also when the proxy is not in TRUSTED_PROXIES.
 */
class RecognizeHttps
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $address = parse_url((string) config('app.url'));

        // By another address, such as the one on the local network, it is
        // still http.
        if (is_array($address)
            && strtolower($address['scheme'] ?? '') === 'https'
            && strtolower($address['host'] ?? '') === $request->getHost()) {
            $request->server->set('HTTPS', 'on');
        }

        return $next($request);
    }
}
