@extends('print.layout')
@use('App\Enums\LabelStyle')

@section('kind', 'label-pages')

@section('page')
    @@page {
        size: {{ $layout->pageWidth }}mm {{ $layout->pageHeight }}mm;
        margin: 0;
    }

    .leaf {
        width: {{ $layout->pageWidth }}mm;
        height: {{ $layout->pageHeight }}mm;
    }

    .label {
        --padding: {{ $layout->padding() }}mm;
        --code: {{ $layout->codeSize() }}mm;
        --name: {{ $layout->nameSize() }}mm;
        --small: {{ $layout->smallSize() }}mm;
        --owner: {{ $layout->ownerSize() }}mm;
        width: {{ $layout->width }}mm;
        height: {{ $layout->height }}mm;
    }
@endsection

@section('content')
    @forelse ($pages as $page)
        <section class="leaf">
            @foreach ($page as $index => $label)
                @php([$left, $top] = $layout->position($index))
                <article
                    @class(['label', 'wide' => $layout->isWide(), 'owned' => $layout->style === LabelStyle::Owner, 'cut' => $isCut])
                    style="left: {{ $left }}mm; top: {{ $top }}mm{{ $label === null ? '' : "; --name: {$layout->nameSize($label['name'])}mm" }}"
                >
                    @if ($label === null)
                        <p class="try">{{ \App\Enums\Language::current()->number($layout->width) }} × {{ \App\Enums\Language::current()->number($layout->height) }} mm</p>
                    @else
                        @if ($layout->style === LabelStyle::Tag)
                            <span class="hole"></span>
                        @endif
                        @if ($layout->style === LabelStyle::Owner)
                            <div class="whose">
                                @if ($group['name'])
                                    <p>{{ __('print.owned_by') }}</p>
                                    <h2>{{ $group['name'] }}</h2>
                                @endif
                            </div>
                            <div class="reach">
                                @if ($group['phone'] || $group['email'])
                                    <p>{{ __('print.found') }}</p>
                                    @if ($group['phone'])
                                        <strong>{{ $group['phone'] }}</strong>
                                    @endif
                                    <p>{{ $group['email'] }}</p>
                                @endif
                            </div>
                        @else
                            <div class="words">
                                @if ($label['size'])
                                    <strong>{{ $label['size'] }}</strong>
                                @endif
                                <h2>{{ $label['name'] }}</h2>
                                @foreach (array_slice(array_filter([$group['name'], $label['detail']]), 0, $layout->lines()) as $line)
                                    <p>{{ $line }}</p>
                                @endforeach
                            </div>
                        @endif
                        <svg viewBox="-3 -3 {{ $label['code']['size'] + 6 }} {{ $label['code']['size'] + 6 }}" shape-rendering="crispEdges" role="img" aria-label="{{ $label['name'] }}"><path d="{{ $label['code']['path'] }}" /></svg>
                        @if ($layout->style === LabelStyle::Owner)
                            <p class="what"><strong>{{ $label['name'] }}</strong>{{ collect([$label['size'], $label['detail'], $label['carry']])->filter()->map(fn ($part) => " · {$part}")->join('') }}</p>
                        @endif
                    @endif
                </article>
            @endforeach
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
