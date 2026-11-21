@extends('admin.auth.layout')
@section('title', '২-ধাপ যাচাই চালু করুন')
@section('main')
<h1 class="font-display font-bold text-[24px]">২-ধাপ যাচাই চালু করুন</h1>
<ol class="list-decimal pl-5 text-[15px] text-ink2 mt-2 space-y-1"><li>ফোনে Google Authenticator বা Authy খুলুন।</li><li>নিচের কিউআর কোড স্ক্যান করুন।</li><li>অ্যাপে দেখানো ৬ অঙ্কের কোড লিখুন।</li></ol>
<div class="w-[200px] mx-auto mt-4">{!! $qr !!}</div>
<details class="text-[13.5px] text-muted mt-2"><summary class="cursor-pointer">স্ক্যান করা যাচ্ছে না?</summary><code class="block mt-1 font-mono break-all">{{ $secret }}</code></details>
<form method="post" action="{{ route('admin.2fa.setup') }}" class="mt-4 grid gap-3">@csrf
  <label><span class="lbl">কোড</span><input name="code" class="field font-mono text-center tracking-[0.3em] text-[20px]" inputmode="numeric" maxlength="6" required autocomplete="one-time-code"></label>
  @error('code')<p class="text-[14.5px] text-brand-dark" role="alert">{{ $message }}</p>@enderror
  <button class="btn-dark w-full">চালু করুন</button>
</form>
@endsection
