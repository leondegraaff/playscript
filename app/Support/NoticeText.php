<?php

namespace App\Support;

/**
 * What a message says, whichever way it is sent.
 */
readonly class NoticeText
{
    /**
     * @param  list<array{title: string, lines: list<string>}>  $items
     */
    public function __construct(
        public string $subject,
        public array $items,
        public string $action,
        public string $url,
    ) {}
}
