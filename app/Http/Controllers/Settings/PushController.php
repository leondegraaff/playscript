<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\PushSubscription;
use App\Models\User;
use App\Support\PushKeys;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Messages on the device someone is using now.
 */
class PushController extends Controller
{
    /** Which subscription this browser has, so that signing out ends it. */
    public const COOKIE = 'push_device';

    /** The push services of the browsers. The server sends to no other address. */
    private const SERVICES = ['fcm.googleapis.com', '*.push.services.mozilla.com', '*.push.apple.com', '*.notify.windows.com'];

    public function store(Request $request): RedirectResponse
    {
        abort_if(PushKeys::find() === null, 404);

        $data = $request->validate([
            'endpoint' => ['required', 'string', 'max:2000', 'url:https', function (string $attribute, mixed $value, Closure $fail): void {
                $address = parse_url((string) $value);

                if (! Str::is(self::SERVICES, $address['host'] ?? '') || isset($address['port']) || isset($address['user'])) {
                    $fail(__('messages.push_service'));
                }
            }],
            // A point on the curve and sixteen bytes, as the browser gives them.
            'public_key' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{87}=?$/'],
            'auth_token' => ['required', 'string', 'regex:/^[A-Za-z0-9_-]{22}(==)?$/'],
        ]);
        /** @var User $user */
        $user = $request->user();
        $device = PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => PushSubscription::hash($data['endpoint'])],
            [...$data, 'user_id' => $user->id, 'device_label' => $this->label((string) $request->userAgent())],
        );
        Cookie::queue(Cookie::forever(self::COOKIE, (string) $device->id));

        return back();
    }

    public function destroy(Request $request): RedirectResponse
    {
        $data = $request->validate(['endpoint' => ['required', 'string', 'max:2000']]);
        /** @var User $user */
        $user = $request->user();
        $user->pushSubscriptions()->where('endpoint_hash', PushSubscription::hash($data['endpoint']))->delete();
        Cookie::queue(Cookie::forget(self::COOKIE));

        return back();
    }

    private function label(string $agent): ?string
    {
        foreach (['iPhone', 'iPad', 'Android', 'Windows', 'Macintosh' => 'Mac', 'Linux'] as $word => $label) {
            if (str_contains($agent, is_string($word) ? $word : $label)) {
                return $label;
            }
        }

        return null;
    }
}
