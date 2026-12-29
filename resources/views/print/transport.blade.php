@extends('print.layout')
@use('App\Support\Photos')

@section('kind', 'flow transport')

@section('content')
    @forelse ($stops as ['place' => $place, 'lines' => $lines])
        <section class="sheet">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ $title }} · {{ $production->name }}</div>
                    <h1>{{ $place['name'] ?? __('print.no_place') }}</h1>
                    @if ($place)
                        @if ($place['address'])
                            <p>{{ $place['address'] }}</p>
                        @endif
                        @if ($contact = implode(' · ', array_filter([$place['contact_name'], $place['contact_phone'], $place['contact_note']])))
                            <p><strong>{{ $contact }}</strong></p>
                        @endif
                        @if ($place['note'])
                            <p class="quiet">{{ $place['note'] }}</p>
                        @endif
                    @endif
                </div>
            </header>
            <table>
                <thead>
                    <tr>
                        <th scope="col" style="width: 60px">{{ __('print.check') }}</th>
                        <th scope="col" style="width: 80px">{{ __('print.photo') }}</th>
                        <th scope="col">{{ __('print.what') }}</th>
                        <th scope="col" style="width: 20%">{{ __('print.spot') }}</th>
                        <th scope="col" style="width: 28%">{{ __('print.size_and_transport') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lines as $line)
                        <tr>
                            <td><span class="check"></span></td>
                            <td>
                                @if ($photo = Photos::dataUri($photos[$line['item_id']] ?? null))
                                    <img class="photo" src="{{ $photo }}" alt="">
                                @endif
                            </td>
                            <th scope="row">
                                {{ $line['name'] }}
                                @if ($line['quantity'] > 1)
                                    <div>{{ __('print.pieces', ['count' => $line['quantity']]) }}</div>
                                @endif
                                @if ($line['for'])
                                    <div class="quiet">{{ __('print.for') }} {{ $line['for'] }}</div>
                                @endif
                            </th>
                            <td>{{ $line['spot'] }}</td>
                            <td>
                                {{ $line['measures'] }}
                                @if ($line['transport'])
                                    <div>{{ $line['transport'] }}</div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
