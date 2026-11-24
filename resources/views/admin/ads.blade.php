@extends('admin.layout')
@section('title', t('বিজ্ঞাপন','Ads'))
@section('main')
<p class="text-ink2 mb-5 max-w-[72ch]">{{ t('প্রতিটি জায়গায় ছবি + লিংক অথবা গুগল অ্যাডসেন্স। অ্যাডসেন্স চালু থাকলেই শুধু গুগলের স্ক্রিপ্ট পাতায় চলার অনুমতি পায়। ভাসমান বিজ্ঞাপন নেই।','Each slot takes an image + link or Google AdSense. Google scripts are only allowed while an AdSense slot is on. No floating ads.') }}</p>
<div class="grid lg:grid-cols-2 gap-5">@foreach ($slots as $s)
<form method="post" action="{{ route('admin.ads.update', $s) }}" enctype="multipart/form-data" class="card p-5 grid gap-3">@csrf
  <div class="flex items-start justify-between gap-3"><div><h2 class="font-display font-bold text-[18px]">{{ $s->name }}</h2><p class="text-[13.5px] text-muted">{{ $s->size }}</p></div>
    <label class="flex items-center gap-2 font-semibold text-[14.5px]"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($s->is_active) class="w-5 h-5 accent-[#0d0d0d]">{{ t('চালু','On') }}</label></div>
  @if ($s->is_active && ! $s->isLive())<p class="text-[13.5px] text-brand-dark">{{ t('চালু, কিন্তু ছবি/কোড বা তারিখ ঠিক নেই, তাই দেখাচ্ছে না।','On, but missing image/code or outside its dates, so not showing.') }}</p>@endif
  <label><span class="lbl">{{ t('ধরন','Type') }}</span><select name="type" class="field"><option value="image" @selected($s->type === 'image')>{{ t('ছবি + লিংক','Image + link') }}</option><option value="adsense" @selected($s->type === 'adsense')>Google AdSense</option></select></label>
  <div class="grid sm:grid-cols-2 gap-3"><label><span class="lbl">{{ t('ছবি','Image') }}</span><input type="file" name="image" accept="image/*" class="text-[14px]"></label><label><span class="lbl">{{ t('লিংক (https)','Link (https)') }}</span><input name="link_url" class="field" value="{{ $s->link_url }}" placeholder="https://"></label></div>
  <div class="grid sm:grid-cols-2 gap-3"><label><span class="lbl">AdSense client</span><input name="adsense_client" class="field font-mono" value="{{ $s->adsense_client }}" placeholder="ca-pub-0000000000000000"></label><label><span class="lbl">AdSense slot</span><input name="adsense_slot" class="field font-mono" value="{{ $s->adsense_slot }}" placeholder="1234567890"></label></div>
  <div class="grid sm:grid-cols-2 gap-3"><label><span class="lbl">{{ t('শুরু','Starts') }}</span><input type="date" name="starts_at" class="field" value="{{ $s->starts_at?->toDateString() }}"></label><label><span class="lbl">{{ t('শেষ','Ends') }}</span><input type="date" name="ends_at" class="field" value="{{ $s->ends_at?->toDateString() }}"></label></div>
  <button class="btn-dark justify-self-start">{{ t('সংরক্ষণ','Save') }}</button>
</form>@endforeach</div>
@endsection
