<?php

namespace App\Listeners;

use App\Http\Controllers\Settings\PushController;
use App\Models\User;
use Illuminate\Auth\Events\Logout;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/**
 * On a device that is shared, the next one must not get the messages of who
 * was here before.
 */
class ForgetPushDevice
{
    public function __construct(private readonly Request $request) {}

    public function handle(Logout $event): void
    {
        $id = $this->request->cookie(PushController::COOKIE);

        if ($event->user instanceof User && is_string($id)) {
            $event->user->pushSubscriptions()->whereKey((int) $id)->delete();
            Cookie::queue(Cookie::forget(PushController::COOKIE));
        }
    }
}
