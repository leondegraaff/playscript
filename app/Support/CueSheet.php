<?php

namespace App\Support;

use App\Enums\AnnotationType;
use App\Enums\Department;

/**
 * The cues beside the text, for light, sound and band. Every cue gets a
 * standby one paragraph earlier.
 *
 * @phpstan-type Row array{line: ScriptLine|null, cues: list<array{kind: AnnotationType, name: string}>, standby: list<AnnotationType>}
 */
class CueSheet
{
    /**
     * @return list<Row> a row without a line holds the standby for the first one
     */
    public static function rows(ScriptScene $scene, Subjects $subjects): array
    {
        $rows = [];
        $previous = ['line' => null, 'cues' => [], 'standby' => []];

        foreach ($scene->lines as $line) {
            $cues = [];

            foreach (BlockContent::annotations($line->content) as $mark) {
                $kind = AnnotationType::from($mark['kind']);

                if (in_array($kind, Department::Tech->annotationTypes(), true)) {
                    $cues[] = [
                        'kind' => $kind,
                        'name' => $mark['note'] ?? $subjects->name($kind->subjectType(), $mark['subjects'][0] ?? null) ?? $mark['text'],
                    ];
                }
            }

            $standby = array_values(array_unique(array_column($cues, 'kind'), SORT_REGULAR));

            if ($previous['line'] !== null || $standby !== []) {
                $rows[] = [...$previous, 'standby' => $standby];
            }

            $previous = ['line' => $line, 'cues' => $cues, 'standby' => []];
        }

        return $previous['line'] === null ? $rows : [...$rows, $previous];
    }
}
