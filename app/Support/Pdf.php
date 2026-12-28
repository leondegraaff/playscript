<?php

namespace App\Support;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Prints a page that carries its own styles, fonts and photos, with a
 * browser without a window. So a pdf equals what the screen shows.
 */
class Pdf
{
    private const CANDIDATES = [
        '/usr/bin/chromium',
        '/usr/bin/chromium-browser',
        '/usr/bin/google-chrome',
        '/Applications/Google Chrome.app/Contents/MacOS/Google Chrome',
        'C:/Program Files/Google/Chrome/Application/chrome.exe',
        'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
        'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
    ];

    public static function fromHtml(string $html): string
    {
        // A profile of its own, or a browser that is already open takes over the work.
        $folder = str_replace('\\', '/', sys_get_temp_dir()).'/print-'.Str::uuid();
        File::makeDirectory("{$folder}/profile", 0700, recursive: true);
        File::put("{$folder}/page.html", $html);

        try {
            $result = Process::timeout(90)->run([
                self::browser(),
                '--headless',
                '--disable-gpu',
                '--disable-dev-shm-usage',
                '--disable-extensions',
                '--disable-background-networking',
                '--no-first-run',
                '--no-pdf-header-footer',
                ...(config('services.chromium.sandbox') ? [] : ['--no-sandbox']),
                "--user-data-dir={$folder}/profile",
                "--print-to-pdf={$folder}/page.pdf",
                'file:///'.ltrim("{$folder}/page.html", '/'),
            ]);

            if (! File::exists("{$folder}/page.pdf")) {
                throw new RuntimeException('The browser made no pdf: '.$result->errorOutput());
            }

            return File::get("{$folder}/page.pdf");
        } finally {
            File::deleteDirectory($folder);
        }
    }

    public static function browser(): string
    {
        $path = config('services.chromium.path');

        if (is_string($path) && $path !== '') {
            return $path;
        }

        foreach (self::CANDIDATES as $candidate) {
            if (@is_file($candidate)) {
                return $candidate;
            }
        }

        throw new RuntimeException('No Chromium found. Set CHROMIUM_PATH.');
    }
}
