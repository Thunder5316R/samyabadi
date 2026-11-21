@props(['label', 'size'])
<aside {{ $attributes->merge(['class' => 'ad']) }} aria-label="বিজ্ঞাপন"><span>বিজ্ঞাপন<br><span class="text-[12px]">{{ $label }} · {{ $size }}</span></span></aside>
