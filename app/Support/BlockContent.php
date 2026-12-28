<?php

namespace App\Support;

use App\Enums\AnnotationType;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The inside of a paragraph as ProseMirror sends it: text with marks and line
 * breaks. Anything else is refused, so that nothing unknown gets stored.
 */
class BlockContent
{
    private const MARKS = ['bold', 'underline', 'direction'];

    /**
     * @return list<array<string, mixed>>
     */
    public static function clean(mixed $content): array
    {
        if (! is_array($content) || ! array_is_list($content)) {
            self::refuse();
        }

        return array_map(self::node(...), $content);
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    public static function plainText(array $content): string
    {
        return implode('', array_map(fn (array $node) => $node['type'] === 'text' ? $node['text'] : "\n", $content));
    }

    /**
     * The words that are said: a direction within a line is not.
     *
     * @param  list<array<string, mixed>>  $content
     */
    public static function spoken(array $content): string
    {
        $words = array_filter(self::parts($content), fn (array $part) => ! $part['is_direction']);

        return trim((string) preg_replace('/\s+/u', ' ', implode(' ', array_column($words, 'text'))));
    }

    /**
     * The text as it reads, with the directions apart.
     *
     * @param  list<array<string, mixed>>  $content
     * @return list<array{text: string, is_direction: bool}>
     */
    public static function parts(array $content): array
    {
        $parts = [];

        foreach ($content as $node) {
            $last = array_key_last($parts);
            $text = $node['type'] === 'text' ? $node['text'] : "\n";
            $isDirection = in_array('direction', array_column($node['marks'] ?? [], 'type'), true);

            if ($last !== null && $parts[$last]['is_direction'] === $isDirection) {
                $parts[$last]['text'] .= $text;
            } else {
                $parts[] = ['text' => $text, 'is_direction' => $isDirection];
            }
        }

        return $parts;
    }

    /**
     * The marks of the departments, each with the words it covers.
     *
     * @param  list<array<string, mixed>>  $content
     * @return list<array{id: string, kind: string, subjects: list<int>, direction: string|null, note: string|null, text: string}>
     */
    public static function annotations(array $content): array
    {
        $found = [];

        foreach ($content as $node) {
            foreach ($node['marks'] ?? [] as $mark) {
                if ($mark['type'] === 'annotation') {
                    $attrs = $mark['attrs'];
                    $found[$attrs['id']] = [
                        'id' => $attrs['id'],
                        'kind' => $attrs['kind'],
                        'subjects' => $attrs['subjects'],
                        'direction' => $attrs['direction'],
                        'note' => $attrs['note'],
                        'text' => ($found[$attrs['id']]['text'] ?? '').$node['text'],
                    ];
                }
            }
        }

        return array_values($found);
    }

    /**
     * The same content without marks of these kinds, in one fixed form, to
     * see whether anything else changed.
     *
     * @param  list<array<string, mixed>>  $content
     * @param  list<AnnotationType>  $kinds
     * @return list<array<string, mixed>>
     */
    public static function without(array $content, array $kinds): array
    {
        $kinds = array_column($kinds, 'value');
        $result = [];

        foreach ($content as $node) {
            $marks = array_map(
                fn (array $mark) => json_encode(self::ordered($mark), JSON_THROW_ON_ERROR),
                array_filter($node['marks'] ?? [], fn (array $mark) => $mark['type'] !== 'annotation' || ! in_array($mark['attrs']['kind'], $kinds, true)),
            );
            sort($marks);
            $last = array_key_last($result);

            if ($last !== null && $node['type'] === 'text' && $result[$last]['type'] === 'text' && $result[$last]['marks'] === $marks) {
                $result[$last]['text'] .= $node['text'];
            } else {
                $result[] = ['type' => $node['type'], 'text' => $node['text'] ?? '', 'marks' => $marks];
            }
        }

        return $result;
    }

    /**
     * With the keys in a fixed order: MySQL gives them back in one of its own.
     *
     * @param  array<array-key, mixed>  $value
     * @return array<array-key, mixed>
     */
    public static function ordered(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $item) => is_array($item) ? self::ordered($item) : $item, $value);
    }

    /**
     * @return array{id: string, kind: string, subjects: list<int>, direction: string|null, note: string|null}
     */
    private static function annotation(mixed $attrs): array
    {
        if (! is_array($attrs)) {
            self::refuse();
        }

        $kind = is_string($attrs['kind'] ?? null) ? AnnotationType::tryFrom($attrs['kind']) : null;
        $subjects = $attrs['subjects'] ?? [];
        $direction = $attrs['direction'] ?? null;
        $note = $attrs['note'] ?? null;

        if (
            $kind === null
            || ! Str::isUuid($attrs['id'] ?? null)
            || ! is_array($subjects) || ! array_is_list($subjects) || count($subjects) > 100
            || array_filter($subjects, fn (mixed $id) => ! is_int($id)) !== []
            || ! in_array($direction, [null, 'on', 'off'], true)
            || ! ($note === null || (is_string($note) && mb_strlen($note) <= 255))
        ) {
            self::refuse();
        }

        return ['id' => $attrs['id'], 'kind' => $kind->value, 'subjects' => $subjects, 'direction' => $direction, 'note' => $note];
    }

    /**
     * @return array<string, mixed>
     */
    private static function node(mixed $node): array
    {
        $type = is_array($node) ? $node['type'] ?? null : null;

        if ($type === 'hardBreak') {
            return ['type' => 'hardBreak'];
        }

        if ($type !== 'text' || ! is_string($node['text'] ?? null) || $node['text'] === '') {
            self::refuse();
        }

        $marks = $node['marks'] ?? [];

        if (! is_array($marks)) {
            self::refuse();
        }

        $marks = array_map(function (mixed $mark): array {
            $type = is_array($mark) ? $mark['type'] ?? null : null;

            return match (true) {
                in_array($type, self::MARKS, true) => ['type' => $type],
                $type === 'annotation' => ['type' => $type, 'attrs' => self::annotation($mark['attrs'] ?? null)],
                default => self::refuse(),
            };
        }, array_values($marks));

        return ['type' => 'text', 'text' => $node['text'], ...($marks === [] ? [] : ['marks' => $marks])];
    }

    private static function refuse(): never
    {
        throw ValidationException::withMessages(['content' => __('messages.invalid_content')]);
    }
}
