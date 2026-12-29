<?php

namespace App\Support;

use App\Enums\AnnotationType;
use Closure;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * The inside of a paragraph for paper, with only the marks the document is
 * for. They look as in the editor; see resources/css/marks.css.
 */
class PrintContent
{
    private const TAGS = ['bold' => 'strong', 'direction' => 'em', 'underline' => 'u'];

    /**
     * @param  list<AnnotationType>  $kinds
     * @param  Collection<int, string>|null  $closed  questions that are answered
     */
    public static function html(ScriptLine $line, array $kinds, ?Collection $closed = null): HtmlString
    {
        $kinds = array_column($kinds, 'value');

        return self::render($line, fn (array $mark) => in_array($mark['kind'], $kinds, true) && ! $closed?->contains($mark['id']));
    }

    /**
     * With every mark that has a number, and that number where it ends.
     *
     * @param  array<string, int>  $numbers  by the id of the mark
     */
    public static function numbered(ScriptLine $line, array $numbers): HtmlString
    {
        return self::render($line, fn (array $mark) => isset($numbers[$mark['id']]), $numbers);
    }

    /**
     * A mark over words in bold and not in bold stays one mark, as in the editor.
     *
     * @param  Closure(array<string, mixed>): bool  $isShown
     * @param  array<string, int>  $numbers
     */
    private static function render(ScriptLine $line, Closure $isShown, array $numbers = []): HtmlString
    {
        $html = '';
        $open = [];
        $ends = [];

        foreach ($line->content as $index => $node) {
            foreach ($node['marks'] ?? [] as $mark) {
                if ($mark['type'] === 'annotation') {
                    $ends[$mark['attrs']['id']] = $index;
                }
            }
        }

        foreach ([...$line->content, null] as $index => $node) {
            $marks = array_values(array_filter(
                $node['marks'] ?? [],
                fn (array $mark) => $mark['type'] === 'annotation' ? $isShown($mark['attrs']) : isset(self::TAGS[$mark['type']]),
            ));
            $same = 0;

            while (isset($open[$same], $marks[$same]) && $open[$same] === $marks[$same]) {
                $same++;
            }

            foreach (array_reverse(array_slice($open, $same)) as $mark) {
                $html .= '</'.(self::TAGS[$mark['type']] ?? 'span').'>';
            }

            foreach (array_keys($ends, $index - 1, true) as $id) {
                $html .= isset($numbers[$id]) ? "<sup>{$numbers[$id]}</sup>" : '';
            }

            foreach (array_slice($marks, $same) as $mark) {
                $html .= $mark['type'] === 'annotation'
                    ? '<span data-annotation="'.e($mark['attrs']['kind']).'">'
                    : '<'.self::TAGS[$mark['type']].'>';
            }

            $open = $marks;
            $html .= match ($node['type'] ?? null) {
                null => '',
                'hardBreak' => '<br>',
                default => e($node['text']),
            };
        }

        return new HtmlString($html);
    }
}
