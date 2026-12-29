<x-mail::layout>
<x-slot:header>
<x-mail::header :url="config('app.url')">
<img src="cid:{{ App\Listeners\AttachMailLogo::NAME }}" alt="" width="36" height="36">
<span>{{ config('app.name') }}</span>
</x-mail::header>
</x-slot:header>

{!! $slot !!}

@isset($subcopy)
<x-slot:subcopy>
<x-mail::subcopy>
{!! $subcopy !!}
</x-mail::subcopy>
</x-slot:subcopy>
@endisset
</x-mail::layout>
