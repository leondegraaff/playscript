@props(['title', 'lines'])

<table class="item" width="100%" cellpadding="0" cellspacing="0" role="presentation">
<tr>
<td class="item-cell">
<strong>{{ $title }}</strong>
@foreach ($lines as $line)
<br>{!! str_replace("\n", '<br>', e(preg_replace('/\R+/u', "\n", $line))) !!}
@endforeach
</td>
</tr>
</table>

