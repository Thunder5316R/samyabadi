@extends('layouts.site')
@section('title', 'সর্বশেষ | সাম্যবাদী')
@section('main')
<div class="wrap pt-6 max-w-[900px]">
  <h1 class="font-display font-extrabold text-[38px] flex items-center gap-3"><span class="w-2.5 h-9 bg-brand inline-block" aria-hidden="true"></span>সর্বশেষ</h1>
  <ol class="border-l-2 border-ink pl-5 mt-6">
    @foreach ($posts as $s)
    <li class="relative pb-6"><span class="absolute -left-[27px] top-1.5 w-3 h-3 rounded-full border-2 {{ $s->published_at->gt(now()->subMinutes(30)) ? 'bg-brand border-brand' : 'bg-white border-ink' }}"></span>
      <a class="story grid sm:grid-cols-[1fr_140px] gap-4" href="{{ $s->url() }}"><span><span class="text-[14px] font-bold">{{ \App\Support\Bn::clock($s->published_at) }}</span> <span class="kick">· {{ $s->category->name }}</span><span class="hl block text-[19px] mt-1">{{ $s->title }}</span></span><x-ph :post="$s" ratio="aspect-[3/2]" class="hidden sm:block" /></a></li>
    @endforeach
  </ol>
  {{ $posts->links() }}
</div>
@endsection
