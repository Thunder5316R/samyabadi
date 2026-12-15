@extends('layouts.site', ['activeSection' => $post->category_id])
@section('title', $post->meta_title ?: $post->title.' | সাম্যবাদী')
@section('description', $post->summary)
@section('ogtype', 'article')
@push('head')
<link rel="canonical" href="{{ $post->url() }}">
@if ($post->imageUrl())<meta property="og:image" content="{{ url($post->imageUrl()) }}">@endif
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'NewsArticle', 'headline' => $post->title, 'datePublished' => $post->published_at->toIso8601String(), 'dateModified' => $post->updated_at->toIso8601String(), 'author' => ['@type' => 'Organization', 'name' => $post->byline ?: 'সাম্যবাদী'], 'publisher' => ['@type' => 'Organization', 'name' => 'সাম্যবাদী']], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}</script>
@endpush
@section('main')
@php($chain = $post->place?->chain() ?? [])
<div class="wrap pt-5 lg:pt-8 grid lg:grid-cols-[minmax(0,1fr)_340px] gap-10">
  <article>
    <nav aria-label="অবস্থান" class="text-[14px] text-muted flex flex-wrap gap-1.5 mb-4"><a href="{{ route('home') }}" class="hover:text-ink">প্রচ্ছদ</a><span aria-hidden="true">›</span><a href="{{ route('section', $post->category) }}" class="font-semibold text-brand">{{ $post->category->name }}</a>@if($post->subcategory)<span aria-hidden="true">›</span><a href="{{ route('section', [$post->category, 'sub' => $post->subcategory->slug]) }}">{{ $post->subcategory->name }}</a>@endif</nav>
    @if ($post->kicker)<p class="kick mb-2">{{ $post->kicker }}</p>@endif
    <h1 class="hl text-[30px] sm:text-[38px] lg:text-[44px] leading-[1.2]">{{ $post->title }}</h1>
    @if ($post->summary)<p class="font-serif text-[18px] sm:text-[20px] text-ink2 mt-4 leading-relaxed">{{ $post->summary }}</p>@endif
    <div class="flex flex-wrap items-center justify-between gap-4 border-y border-line py-3.5 mt-6">
      <div><p class="font-bold text-[16px]">{{ $post->byline ?: 'সাম্যবাদী' }}</p>
        <p class="text-[14px] text-muted">প্রকাশ: {{ \App\Support\Bn::clock($post->published_at) }}, {{ \App\Support\Bn::date($post->published_at) }}@if($post->updated_at->gt($post->published_at->copy()->addMinutes(10))) · হালনাগাদ: {{ \App\Support\Bn::clock($post->updated_at) }}@endif</p></div>
      @php($u = urlencode($post->url()))
      <div class="flex items-center gap-1.5" aria-label="শেয়ার করুন">
        <a href="https://www.facebook.com/sharer/sharer.php?u={{ $u }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-[#1877f2] text-white inline-flex items-center justify-center" aria-label="ফেসবুকে শেয়ার"><x-icon name="fb" /></a>
        <a href="https://wa.me/?text={{ $u }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-[#25d366] text-white inline-flex items-center justify-center" aria-label="হোয়াটসঅ্যাপে শেয়ার"><x-icon name="wa" /></a>
        <a href="https://x.com/intent/post?url={{ $u }}" target="_blank" rel="noopener" class="w-10 h-10 rounded-full bg-ink text-white inline-flex items-center justify-center" aria-label="এক্স-এ শেয়ার"><x-icon name="x" class="w-4 h-4" /></a>
        <button type="button" data-copy class="w-10 h-10 rounded-full border border-line inline-flex items-center justify-center" aria-label="লিংক কপি করুন"><x-icon name="link" /></button>
      </div>
    </div>
    <figure class="mt-6"><x-ph :post="$post" />@if($post->image_caption)<figcaption class="text-[14px] text-muted mt-2">{{ $post->image_caption }}@if($post->image_credit) · ছবি: {{ $post->image_credit }}@endif</figcaption>@endif</figure>
    <div class="flex items-center justify-end gap-2 mt-5 text-[14px] text-muted"><span>লেখার আকার</span><button type="button" data-fs="-1" class="w-10 h-10 rounded-md border border-line font-bold" aria-label="লেখা ছোট করুন">অ−</button><button type="button" data-fs="1" class="w-10 h-10 rounded-md border border-line font-bold text-[17px]" aria-label="লেখা বড় করুন">অ+</button></div>
    <div class="prose-bn font-serif text-ink leading-[1.85] mt-4 max-w-[68ch]" data-article-body>
      @if (count($chain))<p class="font-semibold">{{ collect($chain)->pluck('name')->reverse()->implode(', ') }}</p>@endif
      {!! $post->body !!}{{-- cleaned by HTML Purifier on save --}}
    </div>
    <x-ad-slot key="in_article" class="my-6" />
    @if ($related->isNotEmpty())
    <section class="mt-10"><div class="sec-h"><h2>আরও পড়ুন</h2><a href="{{ route('section', $post->category) }}">{{ $post->category->name }} ›</a></div>
      <div class="grid sm:grid-cols-3 gap-5">@foreach ($related as $r)<div class="border-b border-line sm:border-0"><div class="sm:hidden"><x-row :post="$r" /></div><div class="hidden sm:block"><x-card :post="$r" size="text-[17px]" /></div></div>@endforeach</div>
    </section>
    @endif
  </article>
  <aside class="space-y-8">
    <section class="border border-line rounded-lg"><h2 class="font-display font-bold text-[19px] px-5 pt-4 pb-2 border-b border-line">সর্বশেষ</h2>
      <ol class="px-5">@foreach ($latest as $x)<li class="border-b border-line last:border-0"><a class="story block py-3" href="{{ $x->url() }}"><span class="text-[13px] font-bold text-muted">{{ \App\Support\Bn::clock($x->published_at) }}</span><span class="hl block text-[15.5px] font-semibold mt-0.5">{{ $x->title }}</span></a></li>@endforeach</ol></section>
    <x-ad-slot key="sidebar" />
  </aside>
</div>
@endsection
