@extends('admin.layout')
@section('title', t('সেটিংস','Settings'))
@section('main')
@php($S = fn ($k) => \App\Models\Setting::get($k))
<form method="post" action="{{ route('admin.settings.update') }}" class="grid xl:grid-cols-2 gap-6">@csrf @method('PUT')
  <section class="card p-5 grid gap-3"><h2 class="font-display font-bold text-[19px]">{{ t('সম্পাদকীয় তথ্য (ফুটারে দেখাবে)','Imprint (shown in the footer)') }}</h2>
    <div class="grid sm:grid-cols-2 gap-3"><label><span class="lbl">{{ t('সম্পাদক','Editor') }}</span><input name="editor" class="field" value="{{ $S('editor') }}"></label><label><span class="lbl">{{ t('প্রকাশক','Publisher') }}</span><input name="publisher" class="field" value="{{ $S('publisher') }}"></label></div>
    <label><span class="lbl">{{ t('ঠিকানা','Address') }}</span><input name="address" class="field" value="{{ $S('address') }}"></label>
    <div class="grid sm:grid-cols-2 gap-3"><label><span class="lbl">{{ t('ফোন','Phone') }}</span><input name="phone" class="field" value="{{ $S('phone') }}"></label><label><span class="lbl">{{ t('ই-মেইল','Email') }}</span><input name="email" type="email" class="field" value="{{ $S('email') }}"></label></div>
    <label><span class="lbl">{{ t('ফেসবুক পেজ লিংক','Facebook page URL') }}</span><input name="facebook_url" class="field" value="{{ $S('facebook_url') }}" placeholder="https://facebook.com/..."></label>
  </section>
  <section class="card p-5 grid gap-3 content-start"><h2 class="font-display font-bold text-[19px]">{{ t('ফেসবুকে স্বয়ংক্রিয় পোস্ট','Facebook auto-post') }}</h2>
    <p class="text-[14px] text-ink2">{{ t('প্রকাশের সঙ্গে ফটোকার্ড ও লিংক পেজে পোস্ট হবে। মেটা অ্যাপ থেকে পেজ আইডি ও দীর্ঘমেয়াদি পেজ টোকেন লাগবে।','On publish, the photocard and link are posted to the page. Needs the page ID and a long-lived page token from a Meta app.') }}</p>
    <label><span class="lbl">{{ t('পেজ আইডি','Page ID') }}</span><input name="facebook_page_id" class="field font-mono" value="{{ $S('facebook_page_id') }}" inputmode="numeric"></label>
    <label><span class="lbl">{{ t('পেজ টোকেন','Page token') }}</span><input name="facebook_page_token" type="password" class="field font-mono" autocomplete="off" placeholder="{{ $fbTokenSet ? t('সংরক্ষিত আছে, বদলাতে চাইলে নতুনটি দিন','Saved; enter a new one to replace') : '' }}"></label>
    <label><span class="lbl">Graph API version</span><input name="facebook_graph_version" class="field font-mono" value="{{ $S('facebook_graph_version') ?? 'v21.0' }}"></label>
    <label class="flex items-center gap-3 min-h-[40px]"><input type="hidden" name="facebook_autopost" value="0"><input type="checkbox" name="facebook_autopost" value="1" @checked($S('facebook_autopost') === '1') class="w-5 h-5 accent-[#0d0d0d]"> {{ t('প্রকাশের সঙ্গে স্বয়ংক্রিয় পোস্ট','Auto-post on publish') }}</label>
  </section>
  <div><button class="btn-red">{{ t('সংরক্ষণ','Save') }}</button></div>
</form>
@endsection
