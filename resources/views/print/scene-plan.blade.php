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
                <div class="kicker">{{ $production->title ?? $production->name }}</div>
                <h1>{{ __('print.document.scene-plan') }}</h1>
            </div>
            <div class="count">
                <strong>{{ $minutes($duration['seconds']) }}</strong>
                {{ $duration['unknown'] > 0 ? trans_choice('print.plan_unknown', $duration['unknown']) : __('print.plan_duration') }}
            </div>
        </header>
        @if ($rows === [])
            <p class="empty">{{ __('print.nothing') }}</p>
        @else
            <table>
                <thead>
                    <tr>
                        <th scope="col" style="width: 24%">{{ __('print.plan_scene') }}</th>
                        <th scope="col">{{ __('print.plan_summary') }}</th>
                        <th scope="col" style="width: 28%">{{ __('print.plan_characters') }}</th>
                        <th scope="col" style="width: 10%">{{ __('print.plan_duration') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as ['scene' => $scene, 'music' => $music])
                        @if ($scene)
                            <tr>
                                <th scope="row">{{ $scene['number'] === null ? $scene['title'] : __('print.plan_title', ['number' => $scene['number'], 'title' => $scene['title']]) }}@if ($scene['setting'])<br><span style="font-weight: 400">{{ $scene['setting'] }}</span>@endif</th>
                                <td>{{ $scene['summary'] }}</td>
                                <td>{{ $characters->only($scene['in_text'] ?? $scene['planned'])->pluck('name')->join(', ') }}</td>
                                <td>{{ $scene['seconds'] === null ? '-' : $minutes($scene['seconds']) }}</td>
                            </tr>
                        @else
                            <tr>
                                <td colspan="3">{{ __('print.plan_music', ['title' => $music['title']]) }}</td>
                                <td>{{ $music['seconds'] === null ? '-' : Duration::label($music['seconds']) }}</td>
                            </tr>
                        @endif
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
@endsection
