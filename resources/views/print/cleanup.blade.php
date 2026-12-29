@extends('print.layout')

@section('kind', 'flow cleanup')

@section('content')
    <section class="sheet">
        <header class="big-head">
            <div>
                <h1>{{ $title }}</h1>
                <p>{{ $production->name }} · {{ $event->label() }} {{ \App\Support\EventText::day($event->date) }}</p>
            </div>
        </header>
        <table>
            <thead>
                <tr>
                    <th scope="col" style="width: 60px">{{ __('print.check') }}</th>
                    <th scope="col" style="width: 32%">{{ __('print.what') }}</th>
                    <th scope="col" style="width: 30%">{{ __('print.who') }}</th>
                    <th scope="col">{{ __('print.where_to') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($jobs as $job)
                    <tr>
                        <td><span class="check"></span></td>
                        <th scope="row">{{ $job->title }}</th>
                        <td>{{ $job->audience === \App\Enums\CleanupAudience::Members ? $job->members->implode('display_name', ', ') : __("print.audience.{$job->audience->value}") }}</td>
                        <td>
                            {{ $job->destination }}
                            @if ($job->extra)
                                <div class="quiet">{{ $job->extra }}</div>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>
@endsection
