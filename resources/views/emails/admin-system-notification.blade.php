MMSC system notification

{{ $event }}

@foreach ($details as $label => $value)
{{ $label }}: {{ $value }}
@endforeach

Occurred at: {{ $occurredAt }}
