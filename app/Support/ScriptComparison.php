<?php

namespace App\Support;

use App\Actions\RecordRevision;

/**
 * Two versions of the script side by side, paragraph by paragraph.
 *
 * @phpstan-type Row array{kind: 'same'|'changed'|'added'|'removed', was: ScriptLine|null, now: ScriptLine|null}
 */
class ScriptComparison
{
    /**
     * The scenes of both, in the newest order. A scene that is gone comes last.
     *
     * @return list<array{scene: ScriptScene, rows: list<Row>, changes: int}>
     */
    public static function between(ScriptText $before, ScriptText $after): array
    {
        $old = array_column($before->scenes, null, 'id');
        $new = array_column($after->scenes, null, 'id');
        $result = [];

        foreach ($new + $old as $id => $scene) {
            $rows = self::rows($old[$id]->lines ?? [], $new[$id]->lines ?? []);
            $result[] = [
                'scene' => $scene,
                'rows' => $rows,
                'changes' => count(array_filter($rows, fn (array $row) => $row['kind'] !== 'same')),
            ];
        }

        return $result;
    }

    /**
     * @param  list<ScriptLine>  $before
     * @param  list<ScriptLine>  $after
     * @return list<Row>
     */
    private static function rows(array $before, array $after): array
    {
        $before = array_filter($before, fn (ScriptLine $line) => trim($line->text) !== '');
        $after = array_filter($after, fn (ScriptLine $line) => trim($line->text) !== '');
        $old = array_column($before, null, 'uid');
        $new = array_column($after, null, 'uid');

        // What is gone stays behind the paragraph it followed.
        $gone = [];
        $anchor = '';

        foreach ($old as $uid => $line) {
            if (isset($new[$uid])) {
                $anchor = $uid;
            } else {
                $gone[$anchor][] = ['kind' => 'removed', 'was' => $line, 'now' => null];
            }
        }

        $rows = $gone[''] ?? [];

        foreach ($new as $uid => $line) {
            $was = $old[$uid] ?? null;
            $rows[] = [
                'kind' => match (true) {
                    $was === null => 'added',
                    RecordRevision::differs($was, $line) => 'changed',
                    default => 'same',
                },
                'was' => $was,
                'now' => $line,
            ];
            array_push($rows, ...$gone[$uid] ?? []);
        }

        return $rows;
    }
}
