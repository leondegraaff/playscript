@props(['title', 'lines'])

{{ $title }}
@foreach ($lines as $line)
{{ $line }}
@endforeach

