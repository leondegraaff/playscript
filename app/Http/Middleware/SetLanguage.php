<?php

namespace App\Http\Middleware;

use App\Enums\Language;
use App\Models\Production;
use App\Support\DisplayPairing;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLanguage
{
    public const COOKIE = 'language';

    /** What everybody gets the same: these are in the language of the script. */
    private const PAPERS = ['productions.print.show', 'productions.print.pdf', 'productions.planning.events.call-sheet', 'productions.planning.events.call-sheet.pdf'];

    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $this->set($request);

        return $next($request);
    }

    /** Also for an error page: a request can fail before it gets here. */
    public function set(Request $request): void
    {
        app()->setLocale(($this->ofProduction($request) ?? $request->user()->language ?? $this->ofGuest($request))->value);
    }

    private function ofProduction(Request $request): ?Language
    {
        // A large screen has no user, also where someone is logged in.
        if ($request->routeIs('display.*')) {
            return DisplayPairing::current($request)->production->language ?? $this->ofGuest($request);
        }

        $production = $request->routeIs(...self::PAPERS) ? $request->route('production') : null;

        return $production instanceof Production ? $production->language : null;
    }

    /** The choice made here before, or else what the browser asks for. */
    private function ofGuest(Request $request): Language
    {
        $cookie = $request->cookie(self::COOKIE);
        $standard = Language::standard();
        // Without a wish that can be met it is the first.
        $known = [$standard->value, ...array_diff(array_column(Language::cases(), 'value'), [$standard->value])];

        return Language::tryFrom(is_string($cookie) ? $cookie : '')
            ?? Language::tryFrom((string) $request->getPreferredLanguage($known))
            ?? $standard;
    }
}
