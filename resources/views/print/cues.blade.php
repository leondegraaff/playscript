@extends('print.layout')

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
                <h1>{{ __('print.document.cues') }}</h1>
            </div>
            <div class="count">
                <strong>{{ $count }}</strong>
                {{ __($count === 1 ? 'print.cues_one' : 'print.cues_many') }}
            </div>
        </header>
        @forelse ($scenes as ['scene' => $scene, 'cues' => $cues])
            <table>
                <caption>{{ $scene ? __('print.scene_title', ['number' => $scene->number, 'title' => $scene->title]) : __('print.no_scene') }}</caption>
                <thead>
                    <tr>
                        <th scope="col" style="width: 9%">{{ __('print.cue_number') }}</th>
                        <th scope="col" style="width: 34%">{{ __('print.cue_moment') }}</th>
                        <th scope="col" style="width: 27%">{{ __('print.cue_what') }}</th>
                        <th scope="col">{{ __('print.cue_note') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($cues as ['cue' => $cue, 'moment' => $moment])
                        <tr>
                            <th scope="row">{{ $cue->label() }}</th>
                            <td>{{ $moment }}</td>
                            <td><strong>{{ $cue->text() }}</strong></td>
                            <td>{{ $cue->note }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @empty
            <p class="empty">{{ __('print.nothing') }}</p>
        @endforelse
    </section>
@endsection
