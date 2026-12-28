@extends('print.layout')
@use('App\Support\EventText')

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
    <section class="sheet makeup">
        <header class="big-head">
            <div>
                <div class="kicker">{{ $production->name }}</div>
                <h1>{{ __('print.document.makeup') }}</h1>
                @if ($event !== null)
                    <p>{{ ucfirst(EventText::day($event->date)) }} · {{ $event->label() }} · {{ __('print.curtain', ['time' => $event->start_time]) }}</p>
                @endif
            </div>
        </header>
        @if (collect($chairs)->flatten(1)->isEmpty())
            <p class="empty">{{ __('print.nothing') }}</p>
        @else
            <div class="chairs">
                @foreach ($chairs as $chair => $rows)
                    <section>
                        <h2>{{ __('print.makeup_chair', ['chair' => $chair]) }}</h2>
                        <ol>
                            @forelse ($rows as $row)
                                <li>
                                    <strong class="time">{{ $row['start'] }}</strong>
                                    <span><strong>{{ $row['player'] }}</strong><br>{{ $row['role'] }}</span>
                                    <span class="until">{{ $row['end'] }}</span>
                                </li>
                            @empty
                                <li>{{ __('print.makeup_free') }}</li>
                            @endforelse
                        </ol>
                    </section>
                @endforeach
            </div>
        @endif
    </section>
@endsection
