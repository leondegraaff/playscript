<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" @if ($pdfUrl && $appearance !== \App\Enums\Appearance::System) data-theme="{{ $appearance->value }}" @endif>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }} · {{ $owner ?? $production->name }}</title>
        <style>
            {!! $styles !!}
            @yield('page')
        </style>
    </head>
    <body class="@yield('kind')">
        @if ($pdfUrl)
            <nav class="bar">
                <a href="{{ $backUrl }}">{{ __('print.back') }}</a>
                <a class="main" href="{{ $pdfUrl }}">{{ __('print.download') }}</a>
                <button type="button" onclick="window.print()">{{ __('print.print') }}</button>
            </nav>
        @endif
        <main class="pages">
            @yield('content')
        </main>
    </body>
</html>
