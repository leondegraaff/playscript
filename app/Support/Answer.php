<?php

namespace App\Support;

use App\Enums\AvailabilityStatus;

/**
 * Whether someone can come on a date, and from or until when.
 */
readonly class Answer
{
    public function __construct(
        public AvailabilityStatus $status,
        public ?string $from = null,
        public ?string $until = null,
    ) {}

    /**
     * @return array{status: string, from: string|null, until: string|null}
     */
    public function toArray(): array
    {
        return ['status' => $this->status->value, 'from' => $this->from, 'until' => $this->until];
    }
}
