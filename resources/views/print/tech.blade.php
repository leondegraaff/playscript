@extends('print.layout')
@use('App\Enums\BlockType')
@use('App\Enums\Department')
@use('App\Support\PrintContent')

@section('kind', 'flow')

@section('page')
    @@page {
        margin-bottom: 16mm;
        @@bottom-left { content: {!! \App\Support\PageMargin::text(__('print.tech_footer')) !!}; }
        @@bottom-right { content: {!! \App\Support\PageMargin::text(__('print.page').' ') !!} counter(page) {!! \App\Support\PageMargin::text(' '.__('print.of_word').' ') !!} counter(pages); }
        @@bottom-left, @@bottom-right { font: 12px Inter, sans-serif; }
    }
@endsection

@section('content')
    @forelse ($scenes as ['scene' => $scene, 'rows' => $rows])
        <section class="sheet">
            <header class="tech-head">
                <span class="quiet">{{ implode(' · ', array_filter([$production->name, $production->title, $version])) }}</span>
                <strong>{{ __('print.tech_title') }}</strong>
            </header>
            <h1 class="tech-title">{{ __('print.scene_title', ['number' => $scene->number, 'title' => $scene->title]) }}</h1>
            <p class="quiet">{{ $scene->place() }}</p>
            <div class="boxes">
                @foreach (['light', 'music'] as $kind)
                    <div class="box"><strong>{{ __("print.{$kind}") }}</strong><br>{{ $start->get($scene->id)?->get($kind) ?? __('print.none') }}</div>
                @endforeach
            </div>
            @php($parts = $scene->partTitles())
            @php($index = -1)
            @foreach ($rows as $row)
                @php($line = $row['line'])
                @if ($line)
                    @php($index++)
                    @isset($parts[$index])
                        <h2 class="line title">{{ $parts[$index] }}</h2>
                    @endisset
                @endif
                @continue ($line && trim($line->text) === '' && $row['standby'] === [])
                <div class="row">
                    <div class="cues">
                        @foreach ($row['cues'] as $cue)
                            <div class="go" data-cue="{{ $cue['kind']->value }}"><strong>{{ __('print.go', ['kind' => __("print.kind.{$cue['kind']->value}")]) }}</strong>{{ $cue['name'] }}</div>
                        @endforeach
                        @foreach ($row['standby'] as $kind)
                            <div class="standby" data-cue="{{ $kind->value }}"><strong>{{ __('print.standby', ['kind' => __("print.kind.{$kind->value}")]) }}</strong></div>
                        @endforeach
                    </div>
                    @if ($line)
                        <div @class(['direction' => $line->type === BlockType::Direction])>
                            @if ($line->type === BlockType::Dialogue)
                                <strong class="speaker">{{ $line->speaker }}</strong>
                            @endif
                            {{ PrintContent::html($line, Department::Tech->annotationTypes()) }}
                        </div>
                    @endif
                </div>
            @endforeach
            @include('print.partials.changeover', ['changeover' => $changeovers->get($scene->id)])
            <footer class="foot"><span>{{ __('print.tech_footer') }}</span></footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
