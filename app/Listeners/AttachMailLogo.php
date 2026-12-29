<?php

namespace App\Listeners;

use Illuminate\Mail\Events\MessageSending;

/**
 * The logo goes along in the message. A mail program does not have to fetch it
 * from anywhere, and an installation that is only there at home has one too.
 */
class AttachMailLogo
{
    public const NAME = 'logo.png';

    public function handle(MessageSending $event): void
    {
        if (str_contains((string) $event->message->getHtmlBody(), 'cid:'.self::NAME)) {
            $event->message->embedFromPath(resource_path('images/mail-logo.png'), self::NAME, 'image/png');
        }
    }
}
