<?php

namespace App\Support;

use App\Models\Display;
use App\Models\Production;
use App\Models\ProductionMember;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * How a screen gets its key. The key is in a cookie of the browser of the
 * screen, and the database only has its hash. The code on the screen gives no
 * access: with it a writer points at the screen that may show the production.
 */
class DisplayPairing
{
    public const COOKIE = 'display';

    /** The address of the screen; the cookie goes nowhere else. */
    public const PATH = '/scherm';

    public const CODE_MINUTES = 10;

    private const COOKIE_MINUTES = 24 * 60;

    /** Without what looks alike, and without vowels: no words by accident. */
    private const ALPHABET = '34679CDFGHJKMNPQRTWXY';

    private const NEW_PER_MINUTE = 30;

    /**
     * The production that this browser shows, as long as that is allowed.
     */
    public static function current(Request $request): ?Display
    {
        $token = $request->cookie(self::COOKIE);

        if (! is_string($token)) {
            return null;
        }

        $display = Display::query()
            ->with(['linker.user', 'production'])
            ->where('token_hash', self::hash($token))
            ->where('expires_at', '>', now())
            ->first();

        if ($display !== null && ! $display->isAllowed()) {
            $display->delete();

            return null;
        }

        return $display;
    }

    /**
     * The code for a screen that waits: the one it has, or a new one with a
     * new key.
     */
    public static function waitingCode(Request $request): string
    {
        $token = $request->cookie(self::COOKIE);
        $code = is_string($token) ? Cache::get(self::waitingKey(self::hash($token))) : null;

        if (is_string($code)) {
            return $code;
        }

        abort_unless(RateLimiter::attempt("display-code:{$request->ip()}", self::NEW_PER_MINUTE, fn () => true), 429);

        $token = Str::random(64);
        $hash = self::hash($token);

        do {
            $code = self::newCode();
        } while (! Cache::add(self::codeKey($code), $hash, now()->addMinutes(self::CODE_MINUTES)));

        Cache::put(self::waitingKey($hash), $code, now()->addMinutes(self::CODE_MINUTES));
        self::giveKey($token);

        return $code;
    }

    public static function isWaiting(string $code): bool
    {
        return Cache::has(self::codeKey($code));
    }

    /**
     * Null when nobody waits with this code any more.
     */
    public static function link(Production $production, ProductionMember $member, string $code): ?Display
    {
        $code = Str::upper($code);
        $hash = Cache::pull(self::codeKey($code));

        if (! is_string($hash)) {
            return null;
        }

        Cache::forget(self::waitingKey($hash));

        return self::make($production, $member, $code, $hash);
    }

    /**
     * The browser of this request becomes the screen, without a code.
     */
    public static function linkHere(Request $request, Production $production, ProductionMember $member): Display
    {
        return DB::transaction(function () use ($request, $production, $member): Display {
            self::current($request)?->delete();
            $token = Str::random(64);
            self::giveKey($token);

            return self::make($production, $member, self::newCode(), self::hash($token));
        });
    }

    private static function make(Production $production, ProductionMember $member, string $code, string $hash): Display
    {
        return $production->displays()->create([
            'linked_by' => $member->id,
            'token_hash' => $hash,
            'code' => $code,
            'expires_at' => now()->addHours(Display::HOURS),
        ]);
    }

    private static function giveKey(string $token): void
    {
        Cookie::queue(Cookie::make(self::COOKIE, $token, self::COOKIE_MINUTES, self::PATH));
    }

    private static function newCode(): string
    {
        return implode('', array_map(
            fn () => self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)],
            range(1, 4),
        ));
    }

    private static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    private static function codeKey(string $code): string
    {
        return 'display-code:'.Str::upper($code);
    }

    private static function waitingKey(string $hash): string
    {
        return "display-waiting:{$hash}";
    }
}
