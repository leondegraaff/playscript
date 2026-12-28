@extends('print.layout')

@section('kind', 'fixed call')

@section('content')
    @foreach ($pages as $index => $people)
        <section class="sheet">
            @include('print.partials.call-head')
            @if ($loop->first)
                @include('print.partials.call-boxes', [
                    'label' => __('print.call.time'),
                    'time' => __('print.call.until', ['from' => $event->start_time, 'until' => $event->end_time]),
                    'contact' => __('print.call.cancel_or_late'),
                ])
                @if ($program !== [])
                    <div>
                        <h2>{{ __('print.call.evening') }}</h2>
                        <table class="evening">
                            <thead>
                                <tr>
                                    <th>{{ __('print.call.time') }}</th>
                                    <th>{{ __('print.call.scene') }}</th>
                                    <th>{{ __('print.call.players') }}</th>
                                    <th>{{ __('print.call.remarks') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($program as $row)
                                    <tr>
                                        <th>{{ $row['time'] }}</th>
                                        <td><strong>{{ $row['title'] }}</strong>@if ($row['subtitle'])<br>{{ $row['subtitle'] }}@endif</td>
                                        <td>{{ $row['who'] }}</td>
                                        <td>{{ $row['what'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            @endif
            <div>
                <h2>{{ __('print.call.expected') }}</h2>
                <table class="expected">
                    <thead>
                        <tr>
                            <th>{{ __('print.call.name') }}</th>
                            <th>{{ __('print.call.role') }}</th>
                            <th>{{ __('print.call.from') }}</th>
                            <th>{{ __('print.call.scenes') }}</th>
                            <th>{{ __('print.call.check') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($people as $person)
                            <tr>
                                <th>{{ $person['name'] }}</th>
                                <td>{{ $person['what'] }}</td>
                                <td>@if ($person['is_later'])<strong>{{ $person['time'] }}</strong>@else{{ $person['time'] }}@endif</td>
                                <td>{{ $person['scenes'] }}</td>
                                <td><span class="check"></span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($loop->last && $free)
                    <p class="free">{{ $free }}</p>
                @endif
            </div>
            @if ($loop->first && $event->message)
                <div>
                    <h2>{{ __('print.call.message') }}</h2>
                    <p class="message">{{ $event->message }}</p>
                </div>
            @endif
            <footer class="foot">
                <span>{{ __('print.call.latest', ['link' => $link]) }}</span>
                <span>{{ __('print.page') }} {{ __('print.of', ['index' => $index + 1, 'total' => count($pages)]) }}</span>
            </footer>
        </section>
    @endforeach
@endsection
