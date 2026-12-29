@extends('print.layout')

@section('kind', 'fixed stickers')

@section('content')
    @forelse ($stickers->chunk(12) as $sheet)
        <section class="sheet">
            <div class="labels">
                @foreach ($sheet as ['name' => $name, 'code' => $code])
                    <article class="box">
                        <svg viewBox="-3 -3 {{ $code['size'] + 6 }} {{ $code['size'] + 6 }}" shape-rendering="crispEdges" role="img" aria-label="{{ $name }}"><path d="{{ $code['path'] }}" /></svg>
                        <div>
                            <h2>{{ $name }}</h2>
                            <p>{{ $place->name }}</p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
