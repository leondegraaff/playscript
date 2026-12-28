@extends('print.layout')
@use('App\Enums\BlockType')
@use('App\Support\PrintContent')

@section('kind', 'flow')

@section('page')
    @@page {
        margin-bottom: 16mm;
        @@bottom-left { content: {!! \App\Support\PageMargin::text(implode(' · ', array_filter([$production->name, $title, $version]))) !!}; }
        @@bottom-right { content: {!! \App\Support\PageMargin::text(__('print.page').' ') !!} counter(page) {!! \App\Support\PageMargin::text(' '.__('print.of_word').' ') !!} counter(pages); }
        @@bottom-left, @@bottom-right { font: 12px Inter, sans-serif; }
    }
@endsection

@section('content')
    @forelse ($scenes as $row)
        @php($scene = $row['scene'])
        <section class="sheet">
            <header class="tech-head">
                <span class="quiet">{{ implode(' · ', array_filter([$production->name, $production->title, $version])) }}</span>
                <strong>{{ $title }}</strong>
            </header>
            <h1 class="tech-title">{{ __('print.scene_title', ['number' => $scene->number, 'title' => $scene->title]) }}</h1>
            <p class="quiet">{{ $scene->place() }}</p>
            <dl class="box facts">
                @foreach ([
                    'music' => implode(', ', $row['before']) ?: $start->get($scene->id)?->get('music'),
                    'light' => $start->get($scene->id)?->get('light'),
                    'set' => implode(' · ', $row['set']),
                    'on_stage' => implode(', ', array_filter($row['on_stage'])),
                    'props_title' => implode(' · ', $row['props']),
                ] as $label => $value)
                    <dt>{{ __("print.{$label}") }}</dt>
                    <dd>{{ $value ?: __('print.none') }}</dd>
                @endforeach
            </dl>
            @php($parts = $scene->partTitles())
            @foreach ($row['rows'] as $index => ['line' => $line, 'numbers' => $numbers, 'notes' => $notes, 'comments' => $comments])
                @isset($parts[$index])
                    <h2 class="line title">{{ $parts[$index] }}</h2>
                @endisset
                @continue (trim($line->text) === '' && $comments->isEmpty())
                <div class="noted">
                    <div>
                        @if ($line->type === BlockType::Dialogue)
                            <div class="line said">
                                <b>{{ $line->speaker }}:</b>
                                <p>{{ PrintContent::numbered($line, $numbers) }}</p>
                            </div>
                        @else
                            <p @class(['line', 'direction' => $line->type === BlockType::Direction, 'title' => $line->type === BlockType::Heading])>{{ PrintContent::numbered($line, $numbers) }}</p>
                        @endif
                        @include('print.partials.comments')
                    </div>
                    <div class="margin">
                        @foreach ($notes as $note)
                            <div>
                                <sup>{{ $note['number'] }}</sup>
                                <strong data-annotation="{{ $note['kind']->value }}">{{ __('print.mark.'.($note['direction'] ?? $note['kind']->value)) }}</strong>
                                {{ $note['name'] }}
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach
            @if ($row['loose']->isNotEmpty())
                @include('print.partials.comments', ['comments' => $row['loose']])
            @endif
            @include('print.partials.changeover', ['changeover' => $changeovers->get($scene->id)])
            @if ($row['after'] !== [])
                <p class="changes"><strong>{{ __('print.music_after') }}:</strong> {{ implode(', ', $row['after']) }}</p>
            @endif
            <footer class="foot"><span>{{ implode(' · ', array_filter([$production->name, $title, $version])) }}</span></footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
