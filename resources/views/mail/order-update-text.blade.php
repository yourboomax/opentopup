{{-- Plain text part: no HTML escaping, nothing here is rendered as HTML. --}}
{!! $headline !!}

{!! $intro !!}

@if ($serial)
{!! __('SN or token') !!}: {!! $serial !!}

@endif
@foreach ($rows as $row)
{!! $row['label'] !!}: {!! $row['value'] !!}
@endforeach

{!! $buttonLabel !!}: {!! $buttonUrl !!}
