@extends('layouts.site')
@section('title', 'খুঁজুন | সাম্যবাদী')
@section('main')
<div class="wrap pt-7 max-w-[900px]">
  <h1 class="font-display font-extrabold text-[34px]">খুঁজুন</h1>
  <form role="search" action="{{ route('search') }}" class="mt-4 flex gap-3"><label class="sr-only" for="sq">খোঁজার শব্দ</label><input id="sq" name="q" type="search" value="{{ $q }}" maxlength="80" class="field !min-h-[52px] !text-[18px] flex-1" placeholder="খবর, জায়গা বা বিষয়"><button class="btn-dark !min-h-[52px]">খুঁজুন</button></form>
  @if ($q !== '')<p class="text-[15px] font-semibold text-muted mt-6">“{{ $q }}” লিখে {{ bn($posts->count()) }}টি খবর</p>@endif
  <ul class="mt-1">@forelse ($posts as $s)<li class="border-b border-line"><x-row :post="$s" size="text-[17px]" /></li>@empty @if($q !== '')<li class="py-8 text-muted">কোনো ফলাফল নেই। বানান পরীক্ষা করুন বা অন্য শব্দ লিখুন।</li>@endif @endforelse</ul>
</div>
@endsection
