@props([
    'campaign',
])

<article {{ $attributes->merge(['class' => 'campaign-card']) }}>
    <x-campaign-image :campaign="$campaign" />

    <div class="campaign-card-body">
        <p class="campaign-card-institution">{{ $campaign->institution->name }}</p>
        <h3 class="campaign-card-title">{{ $campaign->title }}</h3>
        <p class="campaign-card-description">
            {{ \Illuminate\Support\Str::limit(\Illuminate\Support\Str::squish($campaign->description), 140) }}
        </p>

        <div class="campaign-card-footer">
            <p>{{ $campaign->institution->city }}/{{ $campaign->institution->state }}</p>
            <p><x-campaign-period :campaign="$campaign" /></p>
            <x-button :href="route('campaigns.show', $campaign)" variant="outline" size="sm"
                :aria-label="'Ver campanha '.$campaign->title">
                Ver campanha
            </x-button>
        </div>
    </div>
</article>
