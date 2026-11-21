@extends('admin.auth.layout')
@section('title', '২-ধাপ যাচাই')
@section('main')
<h1 class="font-display font-bold text-[26px]">২-ধাপ যাচাই</h1>
<p class="text-ink2 text-[15px] mt-1">অথেনটিকেটর অ্যাপে দেখানো ৬ অঙ্কের কোড লিখুন।</p>
<form method="post" action="{{ route('admin.2fa') }}" class="mt-5">@csrf
  <input type="hidden" name="code">
  <fieldset data-otp class="flex justify-between gap-2"><legend class="sr-only">কোড</legend>
    @for ($i = 0; $i < 6; $i++)<input data-digit inputmode="numeric" autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}" maxlength="1" aria-label="অঙ্ক {{ $i + 1 }}" class="w-full max-w-[52px] h-14 text-center text-[24px] font-bold rounded-md border border-[#cfcfcf] focus:border-ink focus:outline-none" @if($i === 0) autofocus @endif>@endfor
  </fieldset>
  @error('code')<p class="text-[14.5px] text-brand-dark mt-3" role="alert">{{ $message }}</p>@enderror
  <label class="flex items-start gap-3 mt-5 cursor-pointer"><input type="checkbox" name="trust_device" value="1" class="mt-1 w-5 h-5 accent-[#0d0d0d]"><span><span class="block font-semibold text-[15px]">এই ডিভাইসকে ৩০ দিন বিশ্বাস করুন</span><span class="block text-[13.5px] text-muted">শুধু নিজের ফোন/কম্পিউটারে, পাবলিক কম্পিউটারে নয়।</span></span></label>
  <button class="btn-dark w-full mt-5">যাচাই করুন</button>
</form>
<details class="mt-4 text-[14.5px]"><summary class="cursor-pointer font-semibold text-ink2 py-2">ফোন হাতের কাছে নেই? রিকভারি কোড ব্যবহার করুন</summary>
  <form method="post" action="{{ route('admin.2fa') }}" class="mt-2 flex gap-2">@csrf<label class="sr-only" for="rc">রিকভারি কোড</label><input id="rc" name="recovery_code" class="field font-mono" placeholder="xxxx-xxxx" autocomplete="off"><button class="btn-line">ব্যবহার</button></form>
</details>
@endsection
