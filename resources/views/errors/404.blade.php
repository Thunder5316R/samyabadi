@extends('layouts.site')
@section('title', 'পাতাটি পাওয়া যায়নি | সাম্যবাদী')
@section('main')
<div class="wrap pt-12 pb-4 max-w-[880px] text-center">
  <p class="font-display font-extrabold text-[96px] leading-none text-brand">৪০৪</p>
  <h1 class="font-display font-bold text-[30px] mt-2">পাতাটি খুঁজে পাওয়া যায়নি</h1>
  <form action="{{ route('search') }}" role="search" class="mt-6 flex gap-2 max-w-[520px] mx-auto"><label class="sr-only" for="nf">খুঁজুন</label><input id="nf" name="q" type="search" class="field flex-1" placeholder="খবর খুঁজুন"><button class="btn-dark">খুঁজুন</button></form>
  <a class="btn-line mt-4" href="{{ route('home') }}">প্রচ্ছদে ফিরুন</a>
</div>
@endsection
