@extends('print.layout')
@use('App\Enums\BlockType')
@use('App\Support\PrintContent')

@section('kind', 'flow')

@section('page')
    @@page {
        margin-bottom: 16mm;
        @@bottom-left { content: {!! \App\Support\PageMargin::text(implode(' · ', array_filter([$name, $player]))) !!}; }
        @@bottom-right { content: counter(page); }
        @@bottom-left, @@bottom-right { font: 12px Inter, sans-serif; }
    }
@endsection

@section('content')
    @forelse ($scenes as $scene)
        <section class="sheet">
            <header class="actor-head">
                <h1>{{ $name }}@if ($player)<span>{{ $player }}</span>@endif</h1>
                <p class="quiet">{{ implode(' · ', array_filter([$production->name, $version, __('print.scene_title', ['number' => $scene->number, 'title' => $scene->title]), $scene->place()])) }}</p>
            </header>
            @php($parts = $scene->partTitles())
            @foreach ($scene->lines as $index => $line)
                @isset($parts[$index])
                    <h2 class="line title">{{ $parts[$index] }}</h2>
                @endisset
                @if ($line->type === BlockType::Dialogue)
                    <div @class(['line', 'said', 'own' => $script->isOwn($scene, $line)])>
                        <b>{{ $line->speaker }}:</b>
                        <p>{{ PrintContent::html($line, $script->marks(), $closed) }}</p>
                        <span class="revision">@if ($line->changed !== null && $line->changed === $number)R{{ $line->changed }}@endif</span>
                    </div>
                @elseif (trim($line->text) !== '')
                    <p @class(['line', 'direction' => $line->type === BlockType::Direction, 'title' => $line->type === BlockType::Heading])>{{ PrintContent::html($line, $script->marks(), $closed) }}</p>
                @endif
            @endforeach
            <footer class="foot"><span>{{ implode(' · ', array_filter([$name, $player])) }}</span></footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
