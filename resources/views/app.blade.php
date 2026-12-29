<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($appearance !== \App\Enums\Appearance::System) data-theme="{{ $appearance->value }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/favicon.svg" type="image/svg+xml">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="{{ route('manifest') }}">
        <meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/lang/'.app()->getLocale().'.ts', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
        @includeWhen(request()->routeIs('display.*'), 'partials.old-browser')
    </body>
</html>
