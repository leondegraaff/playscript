<?php

namespace App\Support;

use App\Enums\DossierPart;

/**
 * What may be in each part of a dossier, and what of it is worth keeping.
 */
class PartContent
{
    private const TEXT = 10000;

    /**
     * @return array<string, list<string>>
     */
    public static function rules(DossierPart $kind): array
    {
        $text = fn (int $length) => ['nullable', 'string', "max:{$length}"];
        $rules = match ($kind) {
            DossierPart::Intro => [
                'text' => $text(280),
                'facts' => ['nullable', 'array', 'max:12'],
                'facts.*.name' => ['nullable', 'required_with:content.facts.*.value', 'string', 'max:40'],
                'facts.*.value' => $text(100),
            ],
            DossierPart::Traits => [
                'traits' => ['nullable', 'array', 'max:20'],
                'traits.*' => $text(60),
                'text' => $text(self::TEXT),
            ],
            DossierPart::Life => [
                'moments' => ['nullable', 'array', 'max:50'],
                'moments.*.when' => $text(60),
                'moments.*.what' => $text(500),
                'moments.*.is_secret' => ['nullable', 'boolean'],
            ],
            DossierPart::Drive => ['wants' => $text(1000), 'stops' => $text(1000), 'fears' => $text(1000)],
            DossierPart::Arc => ['start' => $text(1000), 'end' => $text(1000)],
            DossierPart::Voice => ['quote' => $text(200), 'text' => $text(self::TEXT)],
            default => ['text' => $text(self::TEXT)],
        };

        return array_combine(array_map(fn (string $field) => "content.{$field}", array_keys($rules)), $rules);
    }

    /**
     * Always the same fields, without the rows that were left open.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function clean(DossierPart $kind, array $content): array
    {
        $text = fn (array $from, string $field): ?string => isset($from[$field]) && trim((string) $from[$field]) !== '' ? (string) $from[$field] : null;
        $rows = fn (string $field): array => array_values($content[$field] ?? []);

        return match ($kind) {
            DossierPart::Intro => [
                'text' => $text($content, 'text'),
                'facts' => array_values(array_filter(
                    array_map(fn (array $row) => ['name' => $text($row, 'name'), 'value' => $text($row, 'value')], $rows('facts')),
                    fn (array $row) => $row['value'] !== null,
                )),
            ],
            DossierPart::Traits => [
                'traits' => array_values(array_unique(array_filter($rows('traits'), fn (mixed $trait) => trim((string) $trait) !== ''))),
                'text' => $text($content, 'text'),
            ],
            DossierPart::Life => ['moments' => array_values(array_filter(
                array_map(fn (array $row) => [
                    'when' => $text($row, 'when'), 'what' => $text($row, 'what'), 'is_secret' => (bool) ($row['is_secret'] ?? false),
                ], $rows('moments')),
                fn (array $row) => $row['when'] !== null || $row['what'] !== null,
            ))],
            DossierPart::Drive => ['wants' => $text($content, 'wants'), 'stops' => $text($content, 'stops'), 'fears' => $text($content, 'fears')],
            DossierPart::Arc => ['start' => $text($content, 'start'), 'end' => $text($content, 'end')],
            DossierPart::Voice => ['quote' => $text($content, 'quote'), 'text' => $text($content, 'text')],
            default => ['text' => $text($content, 'text')],
        };
    }

    /**
     * @param  array<string, mixed>  $content
     */
    public static function isEmpty(array $content): bool
    {
        return array_filter($content) === [];
    }

    /**
     * What is left for whoever may not know everything. A hidden moment is
     * gone, and so is the mark that says it could have been hidden.
     *
     * @param  array<string, mixed>  $content
     * @return array<string, mixed>
     */
    public static function withoutSecrets(DossierPart $kind, array $content): array
    {
        return $kind !== DossierPart::Life ? $content : ['moments' => array_values(array_map(
            fn (array $moment) => ['when' => $moment['when'], 'what' => $moment['what']],
            array_filter($content['moments'], fn (array $moment) => ! $moment['is_secret']),
        ))];
    }
}
