@props(['post', 'thumb' => 'w-[96px] sm:w-[112px]', 'size' => 'text-[16.5px]'])
<a class="story flex gap-3.5 py-3.5" href="{{ $post->url() }}">
    <span class="flex-1"><span class="hl block {{ $size }}">{{ $post->title }}</span><span class="meta block mt-1.5">{{ \App\Support\Bn::ago($post->published_at) }}</span></span>
    <x-ph :post="$post" ratio="aspect-square" class="{{ $thumb }} shrink-0" />
</a>
