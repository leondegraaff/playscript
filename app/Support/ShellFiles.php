<?php

namespace App\Support;

/**
 * What a device needs to show the practice pages without a connection: the
 * built scripts, styles and fonts, whatever those load themselves, and the
 * icon in the menu.
 */
class ShellFiles
{
    private const ENTRIES = [
        'resources/css/app.css',
        'resources/js/app.tsx',
        'resources/js/pages/productions/practice/index.tsx',
        'resources/js/pages/productions/practice/offline.tsx',
        'resources/js/pages/productions/practice/scene.tsx',
    ];

    /**
     * @return list<string> paths on this server; none while developing
     */
    public static function all(): array
    {
        $path = public_path('build/manifest.json');

        if (! is_file($path)) {
            return [];
        }

        /** @var array<string, array{file: string, imports?: list<string>, css?: list<string>, assets?: list<string>}> $manifest */
        $manifest = json_decode((string) file_get_contents($path), true);
        $files = [];
        $seen = [];
        $open = [...self::ENTRIES, 'resources/js/lang/'.app()->getLocale().'.ts'];

        while (($key = array_pop($open)) !== null) {
            $chunk = $manifest[$key] ?? null;

            if ($chunk === null || isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            array_push($files, $chunk['file'], ...$chunk['css'] ?? [], ...$chunk['assets'] ?? []);
            array_push($open, ...$chunk['imports'] ?? []);
        }

        $files = array_values(array_unique($files));
        sort($files);

        return ['/favicon.svg', ...array_map(fn (string $file) => "/build/{$file}", $files)];
    }
}
