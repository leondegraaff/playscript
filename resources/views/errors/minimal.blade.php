@php($theme = $appearance ?? \App\Enums\Appearance::System)
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @if ($theme !== \App\Enums\Appearance::System) data-theme="{{ $theme->value }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') - {{ config('app.name') }}</title>
        @vite('resources/css/app.css')
    </head>
    <body>
        <main class="flex min-h-svh flex-col items-center justify-center gap-4 p-4 text-center">
            <p class="text-muted">@yield('code')</p>
            <h1 class="font-serif text-title-mobile font-semibold">@yield('message')</h1>
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center font-semibold underline underline-offset-4">{{ __('messages.to_home') }}</a>
        </main>
    </body>
</html>
