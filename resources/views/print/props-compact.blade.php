@extends('print.layout')

@section('kind', 'fixed compact')

@section('content')
    @forelse ($scenes as ['scene' => $scene, 'index' => $index, 'props' => $props, 'next' => $next])
        <section class="sheet">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.props_title') }} · {{ $production->name }}</div>
                    <h1>{{ __('print.scene', ['number' => $scene->number]) }}</h1>
                    <p>{{ implode(' · ', array_filter([$scene->title, $scene->place()])) }}</p>
                </div>
                <div class="count">
                    <strong>{{ count($props) }}</strong>
                    {{ __(count($props) === 1 ? 'print.pieces_one' : 'print.pieces_many') }}
                </div>
            </header>
            <table>
                <thead>
                    <tr>
                        <th scope="col" style="width: 44%">{{ __('print.prop') }}</th>
                        <th scope="col" style="width: 26%">{{ __('print.who') }}</th>
                        <th scope="col" style="width: 20%">{{ __('print.lies') }}</th>
                        <th scope="col">{{ __('print.check') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($props as ['name' => $name, 'prop' => $prop, 'used_by' => $usedBy])
                        <tr>
                            <th scope="row">{{ $name }}</th>
                            <td>{{ implode(', ', $usedBy) ?: '-' }}</td>
                            <td><strong>{{ $prop->location ?? '-' }}</strong></td>
                            <td><span class="check"></span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <footer class="foot">
                <span>
                    @if ($next)
                        {{ __(count($next['props']) === 1 ? 'print.next_one' : 'print.next_many', ['number' => $next['scene']->number, 'count' => count($next['props'])]) }}
                    @else
                        {{ $version }}
                    @endif
                </span>
                <span>{{ __('print.scene', ['number' => __('print.of', compact('index', 'total'))]) }}</span>
            </footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
