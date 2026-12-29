@foreach ($comments as $comment)
    <div class="remark">
        <strong>{{ implode(' · ', array_filter([__($comment->mark_id ? 'print.mark.question' : 'print.comment'), $comment->author, $comment->department ? __("print.department.{$comment->department->value}") : null])) }}</strong>
        @if ($comment->quote)
            <q>{{ $comment->quote }}</q>
        @endif
        <p>{{ $comment->body }}</p>
        @foreach ($comment->replies as $reply)
            <p><b>{{ $reply->author }}:</b> {{ $reply->body }}</p>
        @endforeach
    </div>
@endforeach
