@extends('admin.auth.layout')
@section('title', 'লগইন')
@section('main')
<h1 class="font-display font-bold text-[26px]">লগইন করুন</h1>
<form method="post" action="{{ route('admin.login') }}" class="mt-5 grid gap-4">@csrf
  <label><span class="lbl">ই-মেইল</span><input name="email" class="field" type="email" autocomplete="username" required value="{{ old('email') }}" autofocus></label>
  <div><label class="lbl" for="pw">পাসওয়ার্ড</label><div class="relative"><input id="pw" name="password" class="field pr-20" type="password" autocomplete="current-password" required><button type="button" data-pw="pw" aria-pressed="false" class="absolute right-1 top-1 h-[36px] px-3 text-[14px] font-semibold text-ink2">দেখুন</button></div></div>
  @error('email')<p class="text-[14.5px] text-brand-dark" role="alert">{{ $message }}</p>@enderror
  <button class="btn-dark w-full">পরবর্তী ধাপ</button>
</form>
@endsection
