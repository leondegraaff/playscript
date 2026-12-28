@extends('print.layout')
@use('App\Support\Photos')

@section('kind', 'fixed')

@section('content')
    @forelse ($players as $looks)
        @php($player = $looks[0]->player())
        <section class="sheet wardrobe">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.document.wardrobe') }} · {{ $production->name }}</div>
                    <h1>{{ $player->display_name }}</h1>
                    <p>{{ $looks->map->name()->join(' · ') }}</p>
                </div>
            </header>
            @if ($looks[0]->makeup_note)
                <div class="box">
                    <div class="kicker">{{ __('print.look_makeup_before') }}</div>
                    {{ $looks[0]->makeup_note }}
                </div>
            @endif
            <h2>{{ __('print.look_roles') }}</h2>
            @foreach ($looks as $look)
                <article class="box role">
                    @if ($photo = Photos::dataUri($look->photos->first()?->path))
                        <img class="photo" src="{{ $photo }}" alt="{{ $look->name() }}">
                    @else
                        <div class="photo">{{ __('print.photo') }}</div>
                    @endif
                    <div>
                        <h3>{{ $look->name() }}</h3>
                        <p>{{ $book->scenes($look) }}</p>
                    </div>
                    <div>
                        @if ($look->description)
                            <p><strong>{{ __('print.look_clothes') }}</strong> {{ $look->description }}</p>
                        @endif
                        @if ($look->makeup_note)
                            <p><strong>{{ __('print.look_makeup') }}</strong> {{ $look->makeup_note }}</p>
                        @endif
                        @if ($look->items->isNotEmpty())
                            <p><strong>{{ __('print.look_items') }}</strong> {{ $look->items->pluck('name')->join(', ') }}</p>
                        @endif
                    </div>
                </article>
            @endforeach
            @if ($changes->has($player->id))
                <h2>{{ __('print.look_changes') }}</h2>
                <dl class="wardrobe-changes">
                    @foreach ($changes[$player->id] as $change)
                        <dt>{{ $change['when'] }}</dt>
                        <dd>{{ __('print.change_from_to', ['from' => $change['from']->name(), 'to' => $change['to']->name()]) }}@if ($change['note']?->what): {{ $change['note']->what }}@endif</dd>
                    @endforeach
                </dl>
            @endif
            <h2>{{ __('print.notes') }}</h2>
            <div class="box wardrobe-notes"></div>
            <footer class="foot">
                <span>{{ implode(' · ', array_filter([$production->name, $version])) }}</span>
                <span>{{ $player->display_name }}</span>
            </footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
