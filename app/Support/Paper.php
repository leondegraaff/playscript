<?php

namespace App\Support;

use App\Models\Production;
use App\Models\Revision;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;

/**
 * What every printed page has in common.
 */
class Paper
{
    /**
     * Which script this is: a revision, or what was written after it.
     */
    public static function version(Production $production, ?Revision $revision = null): ?string
    {
        $last = $revision ?? $production->revisions()->first();

        if ($last === null) {
            return null;
        }

        $isEqual = $revision !== null || ScriptText::ofRevision($last)->equals(ScriptText::current($production));

        return (string) __($isEqual ? 'print.revision' : 'print.after_revision', ['number' => $last->number]);
    }

    public static function download(string $html, string $name): Response
    {
        $name = Str::slug($name);

        return response(Pdf::fromHtml($html), headers: [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "attachment; filename=\"{$name}.pdf\"",
        ]);
    }

    /**
     * Within the page, so that it needs nothing from the server.
     */
    public static function styles(): string
    {
        return (string) preg_replace_callback(
            '#url\("?/?build/(assets/[\w.-]+\.woff2)"?\)#',
            fn (array $match) => 'url(data:font/woff2;base64,'.base64_encode((string) file_get_contents(public_path("build/{$match[1]}"))).')',
            Vite::content('resources/css/print.css'),
        );
    }
}
