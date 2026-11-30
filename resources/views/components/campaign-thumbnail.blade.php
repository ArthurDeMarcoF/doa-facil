@props(['campaign'])

<img
    class="campaign-thumbnail"
    src="{{ $campaign->image ? route('management.campaigns.image', $campaign) : asset('icons/icon-192.png') }}"
    width="56"
    height="56"
    alt=""
    loading="lazy"
>
