@extends('print.layout')
@use('App\Support\ChangeoverCalculator')
@use('App\Support\Duration')

@section('kind', 'fixed')

@section('content')
    @forelse ($changeovers as $index => $changeover)
        @php(['from' => $from, 'to' => $to, 'music' => $music, 'changes' => $changes, 'stays' => $stays, 'seconds' => $seconds] = $changeover)
        @php($groups = collect(ChangeoverCalculator::byPerson($changes)))
        <section class="sheet">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.changeover') }} · {{ $production->name }}</div>
                    <h1>{{ __('print.after', ['number' => $from->number]) }}</h1>
                    <p>{{ implode(' · ', array_filter([
                        __('print.to_scene', ['scene' => $to->number]),
                        implode(', ', array_filter([$to->title, $to->setting])),
                        $music === [] ? null : __('print.during', ['music' => implode(', ', $music)]),
                        $seconds === null ? null : Duration::label($seconds),
                    ])) }}</p>
                </div>
            </header>
            <div class="photos">
                @foreach (['was' => $from, 'becomes' => $to] as $when => $scene)
                    <div>
                        @if ($src = $photo($scene))
                            <img class="photo" src="{{ $src }}" alt="{{ __('print.stage_photo') }}">
                        @else
                            <div class="photo">{{ __('print.stage_photo') }}</div>
                        @endif
                        <strong>{{ implode(' · ', array_filter([__("print.{$when}"), implode(', ', array_filter([$scene->title, $scene->setting]))])) }}</strong>
                    </div>
                @endforeach
            </div>
            <div class="boxes">
                <div class="box"><div class="kicker">{{ __('print.light_box') }}</div>{{ $start->get($to->id)?->get('light') ?? __('print.none') }}</div>
                <div class="box"><div class="kicker">{{ __('print.music_box') }}</div>{{ implode(', ', $music) ?: $start->get($to->id)?->get('music') ?? __('print.none') }}</div>
            </div>
            <h2>{{ __('print.who_does_what') }}</h2>
            <div class="people">
                @foreach ([$groups->whereNotNull('by'), $groups->whereNull('by')] as $isCrew => $column)
                    @if ($column->isNotEmpty() || $isCrew)
                        <div>
                            @foreach ($column as $group)
                                <div class="box">
                                    <strong>{{ $group['by'] ?? __('print.crew') }}</strong>
                                    @foreach ($group['changes'] as $change)
                                        <div class="task">
                                            <span class="check"></span>
                                            @if ($src = $photo($elements[$change['element_id']]))
                                                <img class="thumb" src="{{ $src }}" alt="">
                                            @endif
                                            <span>{{ __($change['was'] === null ? 'print.change_new' : 'print.change', ['element' => $change['element'], 'was' => $change['was'] ?? '', 'becomes' => $change['becomes']]) }}@if ($owner = $elements[$change['element_id']]->owner?->display_name) <span class="quiet">({{ $owner }})</span>@endif</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                            @if ($isCrew && $changes === [])
                                <p>{{ __('print.nothing_changes') }}</p>
                            @endif
                            @if ($isCrew && $stays !== [])
                                <p class="quiet">{{ __('print.stays', ['names' => implode(', ', $stays)]) }}</p>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>
            <section class="notes">
                <h2>{{ __('print.notes') }}</h2>
                <div></div>
            </section>
            <footer class="foot">
                <span>{{ implode(' · ', array_filter([$production->name, $version])) }}</span>
                <span>{{ __('print.changeover_of', ['index' => $index + 1, 'total' => $total]) }}</span>
            </footer>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
