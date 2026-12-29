<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RecognizeHttps;
use App\Http\Middleware\SetLanguage;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(RecognizeHttps::class);

        // A space at the end of a text belongs to the script.
        $isScript = fn (Request $request) => $request->is('productions/*/scenes/*/sync', 'productions/*/scenes/*/import');
        $middleware->trimStrings(except: [$isScript]);
        $middleware->convertEmptyStringsToNull(except: [$isScript]);

        $middleware->encryptCookies(except: ['appearance']);

        $middleware->web(append: [
            SetLanguage::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Whatever is not found or has expired says so in the language of the reader.
        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($request->hasSession()) {
                (new SetLanguage)->set($request);
            }

            return null;
        });
    })->create();
