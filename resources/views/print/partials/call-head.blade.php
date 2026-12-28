<header class="big-head call-head">
    <div>
        <div class="kicker">{{ implode(' · ', array_filter([$title, $production->name, $only ?? null])) }}</div>
        <h1>{{ $day }}</h1>
    </div>
    <p>
        @foreach (array_filter([
            $event->isPublished() ? null : __('print.call.draft'),
            $count ?? null,
            $version === null ? null : __('print.call.script', ['version' => \Illuminate\Support\Str::lcfirst($version)]),
            __('print.call.printed', ['date' => $printed]),
        ]) as $line)
            {{ $line }}<br>
        @endforeach
    </p>
</header>
