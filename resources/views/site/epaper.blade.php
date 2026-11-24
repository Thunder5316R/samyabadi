@extends('layouts.site')
@section('title', 'ই-পেপার | সাম্যবাদী')
@section('main')
<div class="bg-[#2a2a2a] text-white">
  <div class="wrap py-4 flex flex-wrap items-center gap-3">
    <h1 class="font-display font-bold text-[24px] mr-auto">ই-পেপার @if($edition)<span class="text-[#bdbdbd] text-[16px] font-medium">{{ \App\Support\Bn::date($edition->edition_date) }}</span>@endif</h1>
    <form action="{{ route('epaper') }}" class="flex items-center gap-2" data-epaper-date><label class="text-[14px]" for="epd">তারিখ</label>
      <select id="epd" name="date" class="h-11 rounded-md bg-[#3a3a3a] border border-[#555] px-3 text-white">@foreach ($recent as $r)<option value="{{ $r->edition_date->toDateString() }}" @selected($edition && $edition->is($r))>{{ \App\Support\Bn::date($r->edition_date) }}</option>@endforeach</select>
      <noscript><button class="btn-red">দেখুন</button></noscript></form>
    @if ($url)<a href="{{ $url }}" class="btn-red" download>পিডিএফ ডাউনলোড</a>@endif
  </div>
  <div class="wrap pb-8">
    @if ($url)
      <iframe src="{{ $url }}#view=FitH" title="ই-পেপার {{ \App\Support\Bn::date($edition->edition_date) }}" class="w-full h-[80vh] bg-white rounded-md hidden md:block"></iframe>
      <div class="md:hidden rounded-md bg-[#3a3a3a] p-6 text-center">
        <p>মোবাইলে পুরো পত্রিকা পিডিএফ হিসেবে খুলুন।</p>
        <a href="{{ $url }}" class="btn-red mt-4" target="_blank" rel="noopener">ই-পেপার খুলুন</a>
      </div>
    @else
      <p class="py-16 text-center text-[#bdbdbd]">এখনো কোনো ই-পেপার আপলোড হয়নি।</p>
    @endif
  </div>
</div>
@endsection
