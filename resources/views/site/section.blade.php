@extends('layouts.site', ['activeSection' => $category->id])
@section('title', $category->name.' | সাম্যবাদী')
@section('main')
<header class="border-b border-line"><div class="wrap pt-6">
  <nav aria-label="অবস্থান" class="text-[14px] text-muted mb-2"><a href="{{ route('home') }}">প্রচ্ছদ</a> › {{ $category->name }}</nav>
  <h1 class="font-display font-extrabold text-[34px] sm:text-[42px] leading-none flex items-center gap-3"><span class="w-2.5 h-9 bg-brand inline-block" aria-hidden="true"></span>{{ $category->name }}</h1>
  <div class="flex gap-1 overflow-x-auto noscroll mt-4 -mb-px" aria-label="উপবিভাগ">
    <a href="{{ route('section', $category) }}" class="shrink-0 px-3.5 py-3 text-[15.5px] font-semibold border-b-[3px] {{ $sub ? 'border-transparent text-ink2' : 'border-brand' }}">সব</a>
    @foreach ($category->children as $c)<a href="{{ route('section', [$category, 'sub' => $c->slug]) }}" class="shrink-0 px-3.5 py-3 text-[15.5px] font-semibold border-b-[3px] {{ $sub?->id === $c->id ? 'border-brand' : 'border-transparent text-ink2' }}">{{ $c->name }}</a>@endforeach
  </div>
</div></header>
<div class="wrap grid lg:grid-cols-[minmax(0,1fr)_320px] gap-10 pt-7">
  <div>
    @forelse ($posts as $p)
      @if ($loop->first && $posts->onFirstPage())
        <div class="pb-7 border-b border-line"><x-card :post="$p" ratio="aspect-[16/9]" size="text-[26px] sm:text-[30px]" dek="1" /></div>
      @else
        <a class="story grid grid-cols-[1fr_110px] sm:grid-cols-[1fr_200px] gap-4 sm:gap-6 py-5 border-b border-line" href="{{ $p->url() }}">
          <span>@if($p->kicker)<span class="kick block mb-1">{{ $p->kicker }}</span>@endif<span class="hl block text-[18px] sm:text-[21px]">{{ $p->title }}</span>@if($p->summary)<span class="font-serif hidden sm:block text-[16px] text-ink2 mt-2">{{ $p->summary }}</span>@endif<span class="meta block mt-2">{{ $p->byline }} · {{ \App\Support\Bn::ago($p->published_at) }}</span></span>
          <x-ph :post="$p" ratio="aspect-[3/2]" />
        </a>
      @endif
    @empty
      <p class="py-10 text-muted">এই বিভাগে এখনো কোনো খবর নেই।</p>
    @endforelse
    <div class="mt-6">{{ $posts->links() }}</div>
  </div>
  <aside class="space-y-8">
    <section><h2 class="font-display font-bold text-[20px] border-b-2 border-ink pb-2 mb-1">সর্বাধিক পঠিত</h2><ol>@foreach ($mostRead as $x)<li class="border-b border-line"><a class="story grid grid-cols-[30px_1fr] gap-3 py-3" href="{{ $x->url() }}"><span class="font-display font-extrabold text-[24px] text-brand leading-none">{{ bn($loop->iteration) }}</span><span class="hl text-[15.5px] font-semibold">{{ $x->title }}</span></a></li>@endforeach</ol></section>
    <x-ad label="সাইডবার" size="৩০০×২৫০" class="aspect-[6/5] rounded-md" />
  </aside>
</div>
@endsection
