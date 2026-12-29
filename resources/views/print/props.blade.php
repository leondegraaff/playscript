@extends('print.layout')
@use('App\Enums\PropStatus')
@use('App\Support\Photos')

@section('kind', 'fixed')

@section('content')
    @forelse ($scenes as ['scene' => $scene, 'index' => $index, 'props' => $props])
        <section class="sheet">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.props_title') }} · {{ $production->name }}</div>
                    <h1>{{ __('print.scene', ['number' => $scene->number]) }}</h1>
                    <p>{{ implode(' · ', array_filter([$scene->title, $scene->place()])) }}</p>
                </div>
                <div class="count">
                    <strong>{{ __('print.of', ['index' => count(array_filter($props, fn ($row) => $row['prop']?->status === PropStatus::Ready)), 'total' => count($props)]) }}</strong>
                    {{ __('print.ready') }}
                </div>
            </header>
            <div class="cards">
                @foreach ($props as ['name' => $name, 'prop' => $prop, 'used_by' => $usedBy])
                    @php($status = $prop->status ?? PropStatus::ToFind)
                    <article @class(['box', 'card', 'open' => $status === PropStatus::ToFind])>
                        @if ($photo = Photos::dataUri($prop->photo_path ?? $photos[$prop?->id] ?? null))
                            <img class="photo" src="{{ $photo }}" alt="{{ $name }}">
                        @else
                            <div class="photo">{{ __('print.photo') }}</div>
                        @endif
                        <div class="card-head">
                            <h2>{{ $name }}</h2>
                            <span class="status">{{ __("print.status.{$status->value}") }}@if ($prop?->acquire){{ ' · '.__("print.acquire.{$prop->acquire->value}") }}@endif</span>
                        </div>
                        <dl>
                            <dt>{{ __('print.used_by') }}</dt>
                            <dd>{{ implode(', ', $usedBy) ?: '-' }}</dd>
                            <dt>{{ __('print.location') }}</dt>
                            <dd>{{ $prop->location ?? '-' }}</dd>
                            <dt>{{ __('print.owner') }}</dt>
                            <dd>@if ($prop?->owner){{ $prop->owner->display_name }}@else<strong>{{ __('print.nobody') }}</strong>@endif</dd>
                        </dl>
                        <div class="note"><span>{{ __('print.notes') }}</span>{{ $prop?->note }}</div>
                    </article>
                @endforeach
            </div>
            <footer class="foot">
                <span>{{ implode(' · ', array_filter([$production->name, $version])) }}</span>
                <span>{{ __('print.scene', ['number' => __('print.of', compact('index', 'total'))]) }}</span>
            </footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
