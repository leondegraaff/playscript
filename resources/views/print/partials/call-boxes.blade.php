<div class="boxes">
    <div class="box">
        <div class="kicker">{{ $label }}</div>
        <strong>{{ $time }}</strong>
        <p>{{ $more ?? '' }}</p>
    </div>
    <div class="box">
        <div class="kicker">{{ __('print.call.location') }}</div>
        <strong>{{ $event->location ?? '-' }}</strong>
        <p>{{ $event->address }}</p>
    </div>
    <div class="box">
        <div class="kicker">{{ $contact }}</div>
        <strong>{{ $event->contact_name ?? '-' }}</strong>
        <p>{{ $event->contact_phone }}</p>
    </div>
</div>
