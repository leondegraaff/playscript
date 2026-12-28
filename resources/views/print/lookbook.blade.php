@extends('print.layout')
@use('App\Support\Photos')

@section('kind', 'fixed')

@section('content')
    @forelse ($looks as $look)
        <section class="sheet lookbook">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.document.lookbook') }} · {{ $production->name }}</div>
                    <h1>{{ $look->name() }}</h1>
                    <p>{{ implode(' · ', array_filter([$look->player()->display_name, $book->scenes($look)])) }}</p>
                </div>
            </header>
            <div @class(['look-photos', 'single' => $look->photos->count() < 2])>
                @forelse ($look->photos->take(4) as $photo)
                    <img class="photo" src="{{ Photos::dataUri($photo->path) }}" alt="{{ $look->name() }}">
                @empty
                    <div class="photo">{{ __('print.photo') }}</div>
                @endforelse
            </div>
            @if ($look->description)
                <p class="look-text">{{ $look->description }}</p>
            @endif
            @if ($look->makeup_note || $look->makeup_minutes)
                <p class="look-text"><strong>{{ __('print.look_makeup') }}</strong> {{ implode(' · ', array_filter([$look->makeup_note, $look->makeup_minutes ? __('print.look_makeup_minutes', ['minutes' => $look->makeup_minutes]) : null])) }}</p>
            @endif
            @if ($look->items->isNotEmpty())
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ __('print.look_item') }}</th>
                            <th scope="col">{{ __('print.look_how') }}</th>
                            <th scope="col">{{ __('print.who') }}</th>
                            <th scope="col">{{ __('print.look_status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($look->items as $item)
                            <tr>
                                <th scope="row">{{ $item->name }}</th>
                                <td>{{ $item->acquire ? ucfirst(__("print.acquire.{$item->acquire->value}")) : '-' }}</td>
                                <td>{{ $item->owner->display_name ?? __('print.nobody') }}</td>
                                <td>{{ __("print.item_status.{$item->status->value}") }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            <footer class="foot">
                <span>{{ implode(' · ', array_filter([$production->name, $version])) }}</span>
                <span>{{ __('print.of', ['index' => $loop->iteration, 'total' => $loop->count]) }}</span>
            </footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
