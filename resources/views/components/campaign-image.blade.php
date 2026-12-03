@props(['campaign', 'eager' => false, 'alt' => ''])

<div {{ $attributes->class(['campaign-media', 'is-placeholder' => ! $campaign->image]) }}>
    <img
        src="{{ $campaign->image ? route('campaigns.image', $campaign) : asset('icons/icon-192.png') }}"
        alt="{{ $campaign->image ? $alt : '' }}"
        loading="{{ $eager ? 'eager' : 'lazy' }}"
        decoding="async"
    >
</div>
