<?php

namespace App\Support;

/**
 * The keys that prove to a push service who is sending. Without them there is
 * no push, and everything else works the same.
 */
readonly class PushKeys
{
    private function __construct(public string $public, public string $private, public string $subject) {}

    public static function find(): ?self
    {
        ['public' => $public, 'private' => $private, 'subject' => $subject] = config('services.vapid');

        return is_string($public) && $public !== '' && is_string($private) && $private !== ''
            ? new self($public, $private, is_string($subject) && $subject !== '' ? $subject : (string) config('app.url'))
            : null;
    }
}
