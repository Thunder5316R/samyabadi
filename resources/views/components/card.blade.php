@props(['post', 'ratio' => 'aspect-[3/2]', 'size' => 'text-[18px]', 'dek' => false])
<a class="story block" href="{{ $post->url() }}">
    <x-ph :post="$post" :ratio="$ratio" />
    @if ($post->kicker)<p class="kick mt-3 mb-1">{{ $post->kicker }}</p>@endif
    <h3 class="hl {{ $size }} {{ $post->kicker ? '' : 'mt-3' }}">{{ $post->title }}</h3>
    @if ($dek && $post->summary)<p class="font-serif text-[15.5px] text-ink2 mt-2 leading-relaxed">{{ $post->summary }}</p>@endif
    <p class="meta mt-2">{{ \App\Support\Bn::ago($post->published_at) }}</p>
</a>
