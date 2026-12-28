<?php

namespace App\Notifications;

use App\Enums\NotificationType;
use App\Models\ProductionMember;
use App\Support\ChangeDigest;
use App\Support\EventText;
use App\Support\NoticeText;

/**
 * @phpstan-import-type Change from ChangeDigest
 */
class ScheduleChanged extends Notice
{
    /**
     * @param  list<Change>  $changes
     */
    public function __construct(ProductionMember $member, public array $changes)
    {
        parent::__construct($member);
    }

    public function type(): NotificationType
    {
        return NotificationType::ScheduleChanged;
    }

    public function text(): NoticeText
    {
        return new NoticeText(
            __('mail.notice.changed'),
            array_map($this->item(...), $this->changes),
            __('mail.notice.to_schedule'),
            route('productions.planning.mine', $this->member->production),
        );
    }

    /**
     * @param  Change  $change
     * @return array{title: string, lines: list<string>}
     */
    private function item(array $change): array
    {
        ['kind' => $kind, 'before' => $before, 'after' => $after] = $change;
        $now = $after ?? $before ?? [];
        $lines = [(string) __("mail.notice.change.{$kind}")];

        if ($kind === 'changed') {
            $lines = [];

            foreach (['label', 'date', 'call_time', 'end_time', 'location'] as $field) {
                if (($before[$field] ?? null) !== ($after[$field] ?? null)) {
                    $lines[] = __("mail.notice.field.{$field}", [
                        'was' => $this->value($field, $before[$field] ?? null),
                        'now' => $this->value($field, $after[$field] ?? null),
                    ]);
                }
            }
        }

        return [
            'title' => EventText::moment((string) $now['date'], (string) $now['call_time']),
            'lines' => [(string) $now['label'], ...$lines],
        ];
    }

    private function value(string $field, ?string $value): string
    {
        return match (true) {
            $value === null => (string) __('mail.notice.nothing'),
            $field === 'date' => EventText::day($value),
            default => $value,
        };
    }
}
