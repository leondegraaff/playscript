<x-mail::message>
# {{ $text->subject }}

@foreach ($text->items as $item)
<x-mail::item :title="$item['title']" :lines="$item['lines']" />
@endforeach

<x-mail::button :url="$text->url" align="left">
{{ $text->action }}
</x-mail::button>

<x-slot:subcopy>
[{{ __('mail.notice.settings') }}]({{ route('notifications.edit') }})
</x-slot:subcopy>
</x-mail::message>
