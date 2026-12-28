<?php

namespace App\Support;

use App\Enums\AvailabilityStatus;
use Closure;

/**
 * Whether everyone a scene needs can be there. Perhaps and no answer are not
 * a yes.
 */
readonly class SceneReadiness
{
    /**
     * @param  list<array{member_id: int|null, name: string|null, roles: list<string>, answer: array<string, string|null>|null}>  $missing
     * @param  string|null  $from  complete from this time on
     * @param  string|null  $until  complete until this time
     */
    private function __construct(
        public int $total,
        public array $missing,
        public ?string $from = null,
        public ?string $until = null,
    ) {}

    /**
     * On a date, wherever in the evening the scene may come.
     *
     * @param  list<array{member_id: int|null, name: string|null, roles: list<string>}>  $needs
     * @param  Closure(int): Answer  $answer
     */
    public static function on(array $needs, Closure $answer): self
    {
        $from = $until = null;

        $missing = self::missing($needs, $answer, function (Answer $answer) use (&$from, &$until): bool {
            $latest = max($from ?? '', $answer->from ?? '');
            $earliest = min($until ?? '24:00', $answer->until ?? '24:00');

            // Nobody is there at the same time as the others.
            if ($latest >= $earliest) {
                return false;
            }

            $from = $latest === '' ? null : $latest;
            $until = $earliest === '24:00' ? null : $earliest;

            return true;
        });

        return new self(count($needs), $missing, $from, $until);
    }

    /**
     * At a set time of the evening.
     *
     * @param  list<array{member_id: int|null, name: string|null, roles: list<string>}>  $needs
     * @param  Closure(int): Answer  $answer
     */
    public static function between(array $needs, Closure $answer, string $start, string $end): self
    {
        return new self(count($needs), self::missing(
            $needs,
            $answer,
            fn (Answer $answer) => ($answer->from ?? $start) <= $start && ($answer->until ?? $end) >= $end,
        ));
    }

    public function isComplete(): bool
    {
        return $this->missing === [];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'total' => $this->total,
            'available' => $this->total - count($this->missing),
            'missing' => $this->missing,
            'from' => $this->from,
            'until' => $this->until,
        ];
    }

    /**
     * @param  list<array{member_id: int|null, name: string|null, roles: list<string>}>  $needs
     * @param  Closure(int): Answer  $answer
     * @param  Closure(Answer): bool  $fits  whether a part of the evening is enough
     * @return list<array{member_id: int|null, name: string|null, roles: list<string>, answer: array<string, string|null>|null}>
     */
    private static function missing(array $needs, Closure $answer, Closure $fits): array
    {
        $missing = [];

        foreach ($needs as $need) {
            $given = $need['member_id'] === null ? null : $answer($need['member_id']);
            $can = match ($given?->status) {
                AvailabilityStatus::Yes => true,
                AvailabilityStatus::Partial => $fits($given),
                default => false,
            };

            if (! $can) {
                $missing[] = [...$need, 'answer' => $given?->toArray()];
            }
        }

        return $missing;
    }
}
