{{-- Plain text part: no HTML escaping, nothing here is rendered as HTML. --}}
{!! $headline !!}

{!! $intro !!}

@foreach ($rows as $row)
{!! $row['label'] !!}: {!! $row['value'] !!}
@endforeach

{!! __('Open in admin') !!}: {!! $url !!}
