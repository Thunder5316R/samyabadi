@extends('layouts.site')
@section('ticker')
@if ($breaking->isNotEmpty())
<div class="bg-white border-b border-line" data-ticker role="region" aria-label="ব্রেকিং নিউজ">
  <div class="flex items-stretch">
    <span class="shrink-0 flex items-center gap-2 bg-brand text-white font-display font-bold text-[15px] px-4"><span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>ব্রেকিং</span>
    <div class="tick-v flex-1 overflow-hidden [mask-image:linear-gradient(90deg,#000_92%,transparent)]">
      <div class="tick-r">@foreach ([0, 1] as $copy)@foreach ($breaking as $b)<a href="{{ $b->url() }}" class="flex items-center gap-2.5 px-5 py-2.5 text-[15.5px] font-semibold whitespace-nowrap hover:text-brand" @if($copy) tabindex="-1" aria-hidden="true" @endif><span class="text-brand">{{ \App\Support\Bn::ago($b->published_at) }}</span>{{ $b->title }}</a>@endforeach @endforeach</div>
    </div>
    <button type="button" data-ticker-toggle aria-pressed="false" aria-label="টিকার থামান" class="shrink-0 border-l border-line px-4 text-[14px] font-semibold text-ink2 min-w-[64px]">থামান</button>
  </div>
</div>
@endif
@endsection
@section('main')
@if (empty($slots))
  <div class="wrap py-20 text-center text-muted">এখনো কোনো খবর প্রকাশিত হয়নি।</div>
@else
@php($lead = $slots[0])
<section class="wrap grid lg:grid-cols-[minmax(0,8fr)_minmax(0,4fr)] gap-8 pt-6 pb-8" aria-label="প্রধান খবর">
  <div>
    <article>
      <a class="story block" href="{{ $lead->url() }}">
        <x-ph :post="$lead" cap="1" />
        @if ($lead->kicker)<p class="kick mt-4 mb-1.5">{{ $lead->kicker }}</p>@endif
        <h1 class="hl text-[29px] sm:text-[36px] lg:text-[42px] leading-[1.18] {{ $lead->kicker ? '' : 'mt-4' }}">{{ $lead->title }}</h1>
        @if ($lead->summary)<p class="font-serif text-[17px] sm:text-[18px] text-ink2 mt-3 leading-relaxed">{{ $lead->summary }}</p>@endif
      </a>
      <p class="meta mt-3">{{ $lead->byline }} · {{ \App\Support\Bn::ago($lead->published_at) }}</p>
    </article>
    @if (count($slots) > 1)
    <div class="grid sm:grid-cols-3 gap-x-5 mt-7 pt-5 border-t border-line">
      @foreach (array_slice($slots, 1) as $s)
      <div class="border-b border-line sm:border-0 last:border-0"><div class="sm:hidden"><x-row :post="$s" /></div><div class="hidden sm:block"><x-card :post="$s" size="text-[17.5px]" /></div></div>
      @endforeach
    </div>
    @endif
  </div>
  <aside class="lg:sticky lg:top-[64px] self-start border border-line rounded-lg" aria-label="সর্বশেষ ও সর্বাধিক পঠিত">
    <div class="grid grid-cols-2 border-b border-line" role="tablist" data-tabs>
      <button role="tab" aria-selected="true" aria-controls="rail-latest" class="min-h-[52px] font-display font-bold text-[17px] border-b-[3px] -mb-px aria-selected:border-ink aria-[selected=false]:border-transparent aria-[selected=false]:text-muted">সর্বশেষ</button>
      <button role="tab" aria-selected="false" aria-controls="rail-read" class="min-h-[52px] font-display font-bold text-[17px] border-b-[3px] -mb-px aria-selected:border-ink aria-[selected=false]:border-transparent aria-[selected=false]:text-muted">সর্বাধিক পঠিত</button>
    </div>
    <ol id="rail-latest" role="tabpanel" class="px-5">@foreach ($latest as $s)<li class="border-b border-line last:border-0"><a class="story grid grid-cols-[auto_1fr] gap-3 py-3" href="{{ $s->url() }}"><span class="text-[13.5px] font-bold {{ $s->published_at->gt(now()->subMinutes(30)) ? 'text-brand' : 'text-muted' }} pt-0.5 min-w-[78px]">{{ \App\Support\Bn::clock($s->published_at) }}</span><span><span class="hl block text-[16px] font-semibold">{{ $s->title }}</span><span class="meta block mt-1">{{ $s->category->name }}</span></span></a></li>@endforeach</ol>
    <ol id="rail-read" role="tabpanel" class="px-5" hidden>@foreach ($mostRead as $s)<li class="border-b border-line last:border-0"><a class="story grid grid-cols-[34px_1fr] gap-3 py-3" href="{{ $s->url() }}"><span class="font-display font-extrabold text-[26px] text-brand leading-none">{{ bn($loop->iteration) }}</span><span class="hl block text-[16px] font-semibold">{{ $s->title }}</span></a></li>@endforeach</ol>
    <div class="border-t border-line px-5 py-2"><a href="{{ route('latest') }}" class="inline-flex items-center min-h-[44px] font-semibold text-brand">সব খবর দেখুন ›</a></div>
  </aside>
</section>
<div class="wrap"><x-ad label="হেডার লিডারবোর্ড" size="৯৭০×৯০" class="h-[100px] md:h-[110px] rounded-md" /></div>
<div class="wrap grid md:grid-cols-2 lg:grid-cols-4 gap-x-7 gap-y-10 pt-10">
  @foreach ($sections as $i => $sec)
  @php($wide = in_array($i % 6, [0, 3], true))
  @php($f = $sec['posts']->first())
  <section id="{{ $sec['category']->slug }}" class="scroll-mt-[70px] {{ $wide ? 'md:col-span-2' : '' }}">
    <div class="sec-h"><h2>{{ $sec['category']->name }}</h2><a href="{{ route('section', $sec['category']) }}">আরও ›</a></div>
    @if ($wide)
      <div class="grid md:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] gap-6"><x-card :post="$f" ratio="aspect-[16/9]" size="text-[21px]" dek="1" /><ul class="-mt-3.5">@foreach ($sec['posts']->slice(1, 3) as $s)<li class="border-b border-line last:border-0"><x-row :post="$s" thumb="w-[88px]" /></li>@endforeach</ul></div>
    @else
      <x-card :post="$f" size="text-[18.5px]" /><ul class="mt-3 border-t border-line">@foreach ($sec['posts']->slice(1, 2) as $s)<li class="border-b border-line last:border-0"><x-row :post="$s" thumb="w-[76px]" size="text-[15.5px]" /></li>@endforeach</ul>
    @endif
  </section>
  @endforeach
</div>
@endif
@endsection
