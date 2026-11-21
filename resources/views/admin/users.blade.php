@extends('admin.layout')
@section('title', t('প্রতিবেদক ও ব্যবহারকারী','Reporters & users'))
@section('main')
@if ($tp = session('temp_password'))
<div class="card p-4 mb-5 border-l-4 !border-l-brand" role="status"><p class="font-semibold">{{ t('এককালীন পাসওয়ার্ড (আর দেখানো হবে না):','One-time password (shown once):') }}</p><p class="font-mono mt-1">{{ $tp[0] }} · {{ $tp[1] }}</p><p class="text-[13.5px] text-muted mt-1">{{ t('প্রথম লগইনে ২এফএ সেটআপ বাধ্যতামূলক। নিরাপদ উপায়ে পাঠান।','2FA setup is required at first sign-in. Share securely.') }}</p></div>
@endif
<form method="post" action="{{ route('admin.users.store') }}" class="card p-4 mb-5 grid sm:grid-cols-2 lg:grid-cols-[1fr_1fr_160px_1fr_auto] gap-3 items-end">@csrf
  <label><span class="lbl">{{ t('নাম','Name') }}</span><input name="name" class="field" required maxlength="80"></label>
  <label><span class="lbl">{{ t('ই-মেইল','Email') }}</span><input name="email" type="email" class="field" required></label>
  <label><span class="lbl">{{ t('ভূমিকা','Role') }}</span><select name="role" class="field">@foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}">{{ $r->label() }}</option>@endforeach</select></label>
  <label><span class="lbl">{{ t('ডিফল্ট বাইলাইন','Default byline') }}</span><input name="default_byline" class="field" maxlength="120" placeholder="জেলা প্রতিনিধি, ফেনী"></label>
  <button class="btn-dark">{{ t('তৈরি করুন','Create') }}</button>
</form>
<div class="card overflow-x-auto relative"><table class="tbl w-full min-w-[760px]">
  <thead><tr><th>{{ t('নাম','Name') }}</th><th>{{ t('২এফএ','2FA') }}</th><th>{{ t('শেষ লগইন','Last sign-in') }}</th><th>{{ t('ভূমিকা ও অবস্থা','Role & status') }}</th><th></th></tr></thead>
  <tbody>@foreach ($users as $u)<tr>
    <td><p class="font-semibold">{{ $u->name }}</p><p class="text-[13.5px] text-muted">{{ $u->email }}</p></td>
    <td>@if($u->hasTwoFactor())<span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('চালু','On') }}</span>@else<span class="pill bg-brand-tint text-brand-dark">{{ t('বাকি','Pending') }}</span>@endif</td>
    <td class="text-[14px] text-muted">{{ $u->last_login_at ? \App\Support\Bn::ago($u->last_login_at) : '—' }}</td>
    <td><form method="post" action="{{ route('admin.users.update', $u) }}" class="flex flex-wrap gap-2">@csrf @method('PUT')
      <select name="role" class="field !min-h-[38px] !w-auto !text-[14.5px]" aria-label="{{ t('ভূমিকা','Role') }}">@foreach (\App\Enums\Role::cases() as $r)<option value="{{ $r->value }}" @selected($u->role === $r)>{{ $r->label() }}</option>@endforeach</select>
      <select name="is_active" class="field !min-h-[38px] !w-auto !text-[14.5px]" aria-label="{{ t('অবস্থা','Status') }}"><option value="1" @selected($u->is_active)>{{ t('সক্রিয়','Active') }}</option><option value="0" @selected(!$u->is_active)>{{ t('নিষ্ক্রিয়','Disabled') }}</option></select>
      <button class="btn-line !min-h-[38px] !text-[14px]">{{ t('হালনাগাদ','Update') }}</button></form></td>
    <td class="text-right">@unless($u->is(auth()->user()))<form method="post" action="{{ route('admin.users.reset2fa', $u) }}">@csrf<button class="text-brand font-semibold text-[14px] min-h-[38px]">{{ t('২এফএ রিসেট','Reset 2FA') }}</button></form>@endunless</td>
  </tr>@endforeach</tbody>
</table></div>
@endsection
