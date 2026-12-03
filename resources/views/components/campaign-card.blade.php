@props([
    'campaign',
])

<article {{ $attributes->merge(['class' => 'campaign-card']) }}>
    <x-campaign-image :campaign="$campaign" />

    <div class="campaign-card-body">
        <p class="campaign-card-institution">{{ $campaign->institution->name }}</p>
        <h3 class="campaign-card-title">
            <a href="{{ route('campaigns.show', $campaign) }}">{{ $campaign->title }}</a>
        </h3>
        <p class="campaign-card-description">
            {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($campaign->description), 140) }}
        </p>

        <div class="campaign-card-footer">
            <p class="campaign-card-meta">
                <x-icon name="map-pin" />
                {{ $campaign->institution->city }}/{{ $campaign->institution->state }}
            </p>
            <p class="campaign-card-meta">
                <x-icon name="calendar" />
                <span><x-campaign-period :campaign="$campaign" /></span>
            </p>
            <span class="campaign-card-cta" aria-hidden="true">
                Ver campanha
                <x-icon name="arrow-right" />
            </span>
        </div>
    </div>
</article>
