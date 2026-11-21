@props(['post', 'ratio' => 'aspect-[16/9]', 'cap' => false])
@php($url = $post->imageUrl())
<figure {{ $attributes->merge(['class' => "ph $ratio"]) }} @unless($url) data-scene="{{ ['rain','city','river','market','crowd','stadium','textile','chip','assembly','field'][$post->id % 10] }}" data-tone="{{ $post->id % 3 }}" @endunless data-alt="{{ $post->image_caption ?? $post->title }}">
    @if ($url)<img src="{{ $url }}" alt="{{ $post->image_caption ?? $post->title }}" loading="lazy" decoding="async">@endif
    @if ($cap && $post->image_caption)<figcaption class="ph-cap">{{ $post->image_caption }}@if($post->image_credit) · ছবি: {{ $post->image_credit }}@endif</figcaption>@endif
</figure>
