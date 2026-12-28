<?php

use Symfony\Component\Finder\Finder;

/**
 * Two screens that use one key by accident fill in different things.
 */
test('every interface text gets what it asks for', function () {
    $root = dirname(__DIR__, 2);
    $texts = json_decode((string) file_get_contents("{$root}/lang/nl/ui.json"), true);
    $wrong = [];
    $count = 0;

    foreach (Finder::create()->files()->in("{$root}/resources/js")->name(['*.ts', '*.tsx'])->notName('*.test.ts') as $file) {
        preg_match_all('/\bt\(\s*\'([\w.]+)\'\s*(?:,\s*\{([^{}]*)\},?\s*)?\)/', $file->getContents(), $calls, PREG_SET_ORDER);

        foreach ($calls as $call) {
            $count++;
            preg_match_all('/:([a-z_]+)/', $texts[$call[1]] ?? ':missing', $asked);
            $given = array_map(fn (string $part) => trim(explode(':', $part)[0]), explode(',', $call[2] ?? ''));

            if (array_diff($asked[1], $given) !== []) {
                $wrong[] = $file->getRelativePathname().': '.$call[1];
            }
        }
    }

    expect($count)->toBeGreaterThan(500)->and($wrong)->toBe([]);
});
