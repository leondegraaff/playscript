<?php

namespace App\Notifications\Channels;

use App\Models\PushSubscription;
use App\Models\User;
use App\Notifications\Notice;
use App\Support\PushKeys;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\ContentEncoding;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush;

/**
 * Sends a message to every device of someone. A device that is gone is
 * forgotten; one that fails does not keep the others from theirs.
 */
class PushChannel
{
    public function send(User $user, Notice $notice): void
    {
        $keys = PushKeys::find();
        $text = $notice->text();

        if ($keys === null || $text === null) {
            return;
        }

        $sender = app()->make(WebPush::class, [
            'auth' => ['VAPID' => [
                'subject' => $keys->subject,
                'publicKey' => $keys->public,
                'privateKey' => $keys->private,
            ]],
            // Only to the address that was checked, and not for ever.
            'client' => new Client(['timeout' => 15, 'allow_redirects' => false, 'http_errors' => false]),
        ]);
        $payload = json_encode([
            'title' => $text->subject,
            'body' => $notice->pushBody($text),
            'url' => $text->url,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        foreach ($user->pushSubscriptions()->get() as $device) {
            /** @var PushSubscription $device */
            // An iPhone accepts this encoding only.
            $subscription = new Subscription($device->endpoint, $device->public_key, $device->auth_token, ContentEncoding::aes128gcm);
            $report = $sender->sendOneNotification($subscription, $payload, ['TTL' => 86400]);

            if ($report->isSubscriptionExpired()) {
                $device->delete();
            } elseif (! $report->isSuccess()) {
                // Without the endpoint: whoever has that address can reach the device.
                Log::warning('A push message was refused.', ['device' => $device->id, 'status' => $report->getResponse()?->getStatusCode()]);
            }
        }
    }
}
