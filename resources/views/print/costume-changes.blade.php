@extends('print.layout')
@use('App\Support\Duration')

@section('kind', 'flow')

@section('page')
    @@page {
        margin-bottom: 16mm;
        @@bottom-left { content: {!! \App\Support\PageMargin::text(implode(' · ', array_filter([$production->name, $version]))) !!}; }
        @@bottom-right { content: {!! \App\Support\PageMargin::text(__('print.page').' ') !!} counter(page) {!! \App\Support\PageMargin::text(' '.__('print.of_word').' ') !!} counter(pages); }
        @@bottom-left, @@bottom-right { font: 12px Inter, sans-serif; }
    }
@endsection

@section('content')
    <section class="sheet cue-list">
        <header class="big-head">
            <div>
                <div class="kicker">{{ $production->name }}</div>
                <h1>{{ __('print.document.costume-changes') }}</h1>
            </div>
            <div class="count">
                <strong>{{ count($changes) }}</strong>
                {{ __(count($changes) === 1 ? 'print.changes_one' : 'print.changes_many') }}
            </div>
        </header>
        @if ($changes === [])
            <p class="empty">{{ __('print.nothing') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col" style="width: 17%">{{ __('print.change_when') }}</th>
                        <th scope="col" style="width: 12%">{{ __('print.change_player') }}</th>
                        <th scope="col" style="width: 22%">{{ __('print.change_looks') }}</th>
                        <th scope="col" style="width: 12%">{{ __('print.change_time') }}</th>
                        <th scope="col">{{ __('print.cue_what') }}</th>
                        <th scope="col" style="width: 17%">{{ __('print.change_help') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($changes as $change)
                        <tr @class(['tight' => $change['is_tight']])>
                            <td>{{ $change['when'] }}</td>
                            <th scope="row">{{ $change['player'] }}</th>
                            <td>{{ __('print.change_from_to', ['from' => $change['from']->name(), 'to' => $change['to']->name()]) }}</td>
                            <td><strong>{{ Duration::label($change['seconds']) }}</strong>@if ($change['is_tight'])<br><strong class="status">{{ __('print.change_tight') }}</strong>@endif</td>
                            <td>{{ $change['note']?->what }}</td>
                            <td>{{ $change['note']?->help() }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
