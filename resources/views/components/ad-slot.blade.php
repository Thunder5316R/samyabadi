@props(['key'])
@php($ad = \App\Models\AdSlot::live($key))
@if ($ad)
<aside {{ $attributes->merge(['class' => 'flex flex-col items-center']) }} aria-label="বিজ্ঞাপন">
  <span class="text-[11.5px] text-muted mb-1">বিজ্ঞাপন</span>
  @if ($ad->type === 'image')
    @if ($ad->link_url)<a href="{{ $ad->link_url }}" target="_blank" rel="sponsored noopener noreferrer">@endif
    <img src="{{ $ad->imageUrl() }}" alt="বিজ্ঞাপন" class="max-w-full h-auto" loading="lazy">
    @if ($ad->link_url)</a>@endif
  @else
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client={{ $ad->adsense_client }}" crossorigin="anonymous"></script>
    <ins class="adsbygoogle block w-full" data-ad-client="{{ $ad->adsense_client }}" data-ad-slot="{{ $ad->adsense_slot }}" data-ad-format="auto" data-full-width-responsive="true"></ins>
  @endif
</aside>
@endif
