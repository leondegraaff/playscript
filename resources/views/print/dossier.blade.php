@extends('print.layout')
@use('App\Enums\DossierPart')

@section('kind', 'flow')

@section('page')
    @@page {
        margin-bottom: 16mm;
        @@bottom-left { content: {!! \App\Support\PageMargin::text(implode(' · ', array_filter([$production->name, $version, $withHidden ? __('print.dossier.hidden') : null]))) !!}; }
        @@bottom-right { content: {!! \App\Support\PageMargin::text(__('print.page').' ') !!} counter(page) {!! \App\Support\PageMargin::text(' '.__('print.of_word').' ') !!} counter(pages); }
        @@bottom-left, @@bottom-right { font: 12px Inter, sans-serif; }
    }
@endsection

@section('content')
    @forelse ($dossiers as $dossier)
        <section class="sheet dossier">
            <header class="big-head">
                <div>
                    <div class="kicker">{{ __('print.document.dossier') }} · {{ $production->title ?? $production->name }}</div>
                    <h1>{{ $dossier['name'] }}</h1>
                    @if ($line = implode(' · ', array_filter([
                        implode(', ', $dossier['aliases']),
                        implode(', ', array_map(fn (array $player) => $player['generation'] ? "{$player['name']} ({$player['generation']})" : $player['name'], $dossier['players'])),
                    ])))
                        <p>{{ $line }}</p>
                    @endif
                    @if ($withHidden)
                        <p><strong>{{ __('print.dossier.hidden') }}</strong></p>
                    @endif
                </div>
            </header>
            @foreach ($dossier['parts'] as ['kind' => $kind, 'title' => $title, 'content' => $content])
                <section>
                    <h2>{{ $title ?? __("print.dossier.{$kind->value}", ['name' => $dossier['name']]) }}</h2>
                    @if ($content['quote'] ?? null)
                        <p class="quote">{{ $content['quote'] }}</p>
                    @endif
                    @if ($content['traits'] ?? [])
                        <p><strong>{{ implode(' · ', $content['traits']) }}</strong></p>
                    @endif
                    @if ($content['text'] ?? null)
                        <p>{{ $content['text'] }}</p>
                    @endif
                    @php($rows = match ($kind) {
                        DossierPart::Intro => array_map(fn (array $fact) => [$fact['name'], $fact['value']], $content['facts'] ?? []),
                        DossierPart::Life => array_map(fn (array $moment) => [$moment['when'], $moment['what']], $content['moments']),
                        DossierPart::Drive => array_map(fn (string $field) => [__("print.dossier.{$field}"), $content[$field]], ['wants', 'stops', 'fears']),
                        DossierPart::Arc => array_map(fn (string $field) => [__("print.dossier.{$field}"), $content[$field]], ['start', 'end']),
                        default => [],
                    })
                    @if ($rows)
                        <table>
                            @foreach ($rows as [$name, $value])
                                @if ($value !== null || $kind === DossierPart::Life)
                                    <tr>
                                        <th scope="row">{{ $name }}</th>
                                        <td>{{ $value }}</td>
                                    </tr>
                                @endif
                            @endforeach
                        </table>
                    @endif
                </section>
            @endforeach
            @if ($dossier['relations'])
                <section>
                    <h2>{{ __('print.dossier.relations') }}</h2>
                    <table>
                        @foreach ($dossier['relations'] as $relation)
                            <tr>
                                <th scope="row">{{ $relation['with'] }}</th>
                                <td>{{ $relation['label'] }}@if ($relation['end_label']) → {{ $relation['end_label'] }}@endif</td>
                            </tr>
                        @endforeach
                    </table>
                </section>
            @endif
            @if ($scenes = array_filter($dossier['scenes'], fn (array $scene) => $scene['is_in']))
                <section>
                    <h2>{{ __('print.dossier.in_play') }}</h2>
                    <p>{{ implode(', ', array_map(fn (array $scene) => $scene['number'] === null ? $scene['title'] : __('print.plan_title', ['number' => $scene['number'], 'title' => $scene['title']]), $scenes)) }}</p>
                    @if ($dossier['text']['lines'])
                        <p>{{ trans_choice('print.dossier.lines', $dossier['text']['lines']) }} · {{ $minutes($dossier['text']['seconds']) }}</p>
                    @endif
                </section>
            @endif
            @if ($images = array_filter($dossier['images'], fn (array $image) => $image['photo']))
                <div class="images">
                    @foreach ($images as $image)
                        <figure>
                            <img src="{{ $image['photo'] }}" alt="">
                            @if ($image['caption'])
                                <figcaption>{{ $image['caption'] }}</figcaption>
                            @endif
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        <p class="empty">{{ __('print.nothing') }}</p>
    @endforelse
@endsection
