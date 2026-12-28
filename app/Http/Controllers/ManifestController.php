<?php

namespace App\Http\Controllers;

use App\Support\Tokens;
use Illuminate\Http\JsonResponse;

/**
 * What a phone needs to put the tool on its home screen.
 */
class ManifestController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $colors = Tokens::light();
        $icon = fn (string $size, string $purpose = 'any') => [
            'src' => $purpose === 'any' ? "/icon-{$size}.png" : "/icon-{$purpose}-{$size}.png",
            'sizes' => "{$size}x{$size}",
            'type' => 'image/png',
            'purpose' => $purpose,
        ];

        return response()->json([
            'id' => '/',
            'name' => config('app.name'),
            'short_name' => config('app.name'),
            'lang' => app()->getLocale(),
            'start_url' => '/',
            'scope' => '/',
            'display' => 'standalone',
            'background_color' => $colors['ground'],
            'theme_color' => $colors['ground'],
            'icons' => [$icon('192'), $icon('512'), $icon('512', 'maskable')],
        ], headers: ['Content-Type' => 'application/manifest+json'], options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }
}
