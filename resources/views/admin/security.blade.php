@extends('admin.layout')
@section('title', t('আমার নিরাপত্তা','My security'))
@section('main')
@if ($codes = session('recovery_codes'))
<div class="card p-5 mb-6 border-l-4 !border-l-brand" role="status">
  <h2 class="font-display font-bold text-[19px]">{{ t('রিকভারি কোড: এখনই প্রিন্ট করে রাখুন','Recovery codes: print them now') }}</h2>
  <p class="text-[14.5px] text-ink2 mt-1">{{ t('প্রতিটি কোড একবার কাজ করে। এই পাতা ছাড়লে আর দেখা যাবে না।','Each works once. They will not be shown again.') }}</p>
  <ul class="grid grid-cols-2 sm:grid-cols-4 gap-2 font-mono text-[15px] bg-soft rounded-md p-3 mt-3">@foreach ($codes as $c)<li>{{ $c }}</li>@endforeach</ul>
</div>
@endif
<div class="grid xl:grid-cols-2 gap-6">
  <section class="card"><h2 class="font-display font-bold text-[19px] px-5 py-4 border-b border-line">{{ t('বিশ্বস্ত ডিভাইস','Trusted devices') }}</h2>
    <ul>@forelse ($devices as $d)<li class="px-5 py-3.5 border-b border-line last:border-0 flex items-center gap-3"><span class="flex-1"><span class="block font-semibold">{{ $d->name }}</span><span class="block text-[13.5px] text-muted">{{ $d->ip }} · {{ t('শেষ ব্যবহার','Last used') }} {{ \App\Support\Bn::ago($d->last_used_at ?? $d->created_at) }}</span></span>
      <form method="post" action="{{ route('admin.security.device', $d->id) }}">@csrf @method('DELETE')<button class="text-brand font-semibold text-[14px] min-h-[40px]">{{ t('বাতিল','Revoke') }}</button></form></li>@empty<li class="px-5 py-6 text-muted">{{ t('কোনো বিশ্বস্ত ডিভাইস নেই।','No trusted devices.') }}</li>@endforelse</ul></section>
  <section class="card p-5"><h2 class="font-display font-bold text-[19px]">{{ t('নতুন রিকভারি কোড','New recovery codes') }}</h2>
    <p class="text-[14.5px] text-ink2 mt-1">{{ t('বাকি আছে:','Remaining:') }} {{ bn(count(auth()->user()->two_factor_recovery_codes ?? [])) }}</p>
    <form method="post" action="{{ route('admin.security.codes') }}" class="grid gap-3 mt-3">@csrf<label><span class="lbl">{{ t('পাসওয়ার্ড দিয়ে নিশ্চিত করুন','Confirm with password') }}</span><input name="password" type="password" class="field" required autocomplete="current-password"></label><button class="btn-dark justify-self-start">{{ t('নতুন কোড তৈরি','Regenerate') }}</button></form></section>
  <section class="card p-5"><h2 class="font-display font-bold text-[19px]">{{ t('পাসওয়ার্ড বদলান','Change password') }}</h2>
    <form method="post" action="{{ route('admin.security.password') }}" class="grid gap-3 mt-3">@csrf @method('PUT')
      <label><span class="lbl">{{ t('বর্তমান পাসওয়ার্ড','Current password') }}</span><input name="current_password" type="password" class="field" required autocomplete="current-password"></label>
      <label><span class="lbl">{{ t('নতুন পাসওয়ার্ড (কমপক্ষে ১২ অক্ষর, অক্ষর ও সংখ্যা)','New password (12+ chars, letters and numbers)') }}</span><input name="password" type="password" class="field" required minlength="12" autocomplete="new-password"></label>
      <label><span class="lbl">{{ t('আবার লিখুন','Repeat') }}</span><input name="password_confirmation" type="password" class="field" required autocomplete="new-password"></label>
      <button class="btn-dark justify-self-start">{{ t('বদলান','Change') }}</button></form></section>
</div>
@endsection
