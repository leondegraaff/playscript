@extends('print.layout')

@section('kind', 'fixed call')

@section('content')
    @foreach ($pages as $index => ['columns' => $columns, 'next' => $next])
        <section class="sheet">
            @include('print.partials.call-head')
            @if ($loop->first)
                @include('print.partials.call-boxes', [
                    'label' => __('print.call.start'),
                    'time' => $event->start_time,
                    'more' => $open === null ? null : __('print.call.open_at', ['time' => $open->time]),
                    'contact' => __('print.call.late_or_ill'),
                ])
                <div>
                    <h2>{{ __('print.call.program') }}</h2>
                    <table class="program">
                        <thead>
                            <tr>
                                <th>{{ __('print.call.time') }}</th>
                                <th>{{ __('print.who') }}</th>
                                <th>{{ __('print.call.what') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($program as ['time' => $time, 'who' => $who, 'what' => $what])
                                <tr><th>{{ $time }}</th><th>{{ $who }}</th><td>{{ $what }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
            @if (array_filter($columns) !== [])
                <div>
                    <h2>{{ __('print.call.present') }}</h2>
                    <div class="columns">
                        @foreach ($columns as $sections)
                            <div>
                                @foreach ($sections as $section)
                                    <h3>{{ $section['name'] }} · {{ $section['time'] }}</h3>
                                    @foreach ($section['people'] as $person)
                                        <div class="person">
                                            <span class="check"></span>
                                            <span>{{ implode(' · ', array_filter([$person['name'], $person['what']])) }} @if ($person['time'])<strong>{{ $person['time'] }}</strong>@endif</span>
                                        </div>
                                    @endforeach
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
            <footer class="foot">
                <span>{{ $next ?? __('print.call.latest', ['link' => $link]) }}</span>
                <span>{{ __('print.page') }} {{ __('print.of', ['index' => $index + 1, 'total' => count($pages)]) }}</span>
            </footer>
        </section>
    @endforeach
@endsection
