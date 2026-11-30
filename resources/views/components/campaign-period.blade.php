@props(['campaign'])

@if (! $campaign->end_date)
    A partir de
@endif
<time datetime="{{ $campaign->start_date->toDateString() }}">{{ $campaign->start_date->format('d/m/Y') }}</time>
@if ($campaign->end_date)
    a <time datetime="{{ $campaign->end_date->toDateString() }}">{{ $campaign->end_date->format('d/m/Y') }}</time>
@endif
