@extends('admin.layout')
@section('title', t('এআই নিউজ · উৎস','AI News · Sources'))
@section('main')
@include('admin.ai-news._tabs')
<p class="text-ink2 mb-5 max-w-[80ch]">{{ t('প্রতিটি উৎস চালু করার আগে: ১) পরীক্ষাগারে পরীক্ষা চালান, ২) সাইটের ব্যবহারের শর্তাবলি (Terms) পড়ে দেখুন সংবাদ সংগ্রহ/স্বয়ংক্রিয় পাঠ অনুমোদিত কি না, ৩) যা দেখেছেন তা নোটে লিখে নিশ্চিত করুন।','Before switching a source on: 1) run the testing lab, 2) read the site\'s terms of use to check whether automated reading is permitted, 3) record what you found and confirm.') }}</p>

@foreach ($sources as $s)
<section class="card mb-5">
  <form method="post" action="{{ route('admin.ai-news.sources.update', $s) }}" class="p-5 grid md:grid-cols-[1fr_1.4fr_1.6fr_auto] gap-3 items-end">@csrf @method('PUT')
    <label><span class="lbl">{{ t('নাম','Name') }}</span><input name="name" class="field" value="{{ $s->name }}" required maxlength="80"></label>
    <label><span class="lbl">{{ t('হোমপেজ','Homepage') }}</span><input name="homepage_url" class="field font-mono text-[14px]" value="{{ $s->homepage_url }}" required></label>
    <label><span class="lbl">{{ t('ফিড / নিউজ সাইটম্যাপ','Feed / news sitemap') }}</span><input name="feed_url" class="field font-mono text-[14px]" value="{{ $s->feed_url }}" placeholder="{{ t('পরীক্ষাগার থেকে বেছে নিন','Pick from the testing lab') }}"></label>
    <div class="flex items-center gap-3">
      <label class="flex items-center gap-2 min-h-[44px]"><input type="hidden" name="is_active" value="0"><input type="checkbox" name="is_active" value="1" @checked($s->is_active) @disabled(! $s->terms_confirmed_at) class="w-5 h-5 accent-[#0d0d0d]">{{ t('চালু','On') }}</label>
      <button class="btn-dark">{{ t('সংরক্ষণ','Save') }}</button>
    </div>
  </form>
  <div class="px-5 pb-4 flex flex-wrap items-center gap-3 text-[14px]">
    @include('admin.ai-news._status', ['s' => $s->last_test_status])
    <span class="text-muted">{{ bn($s->items_count) }} {{ t('টি শিরোনাম','headlines') }}</span>
    <a href="{{ route('admin.ai-news.testing', ['source' => $s->id]) }}" class="font-semibold underline">{{ t('পরীক্ষাগারে খুলুন','Open in testing lab') }}</a>
    <form method="post" action="{{ route('admin.ai-news.sources.destroy', $s) }}" class="ml-auto" onsubmit="return confirm('{{ t('উৎস ও এর সংগৃহীত শিরোনাম মুছে যাবে।','This deletes the source and its headlines.') }}')">@csrf @method('DELETE')<button class="text-brand font-semibold min-h-[38px]">{{ t('মুছুন','Delete') }}</button></form>
  </div>
  <div class="border-t border-line px-5 py-4 bg-soft/60">
    @if ($s->terms_confirmed_at)
      <div class="flex flex-wrap items-start gap-3"><p class="flex-1 text-[14px]"><span class="pill bg-[#e3f4e8] text-[#13663a] mr-2">{{ t('শর্তাবলি যাচাই করা','Terms reviewed') }}</span>{{ \App\Support\Bn::date($s->terms_confirmed_at) }} · {{ $s->terms_note }}</p>
      <form method="post" action="{{ route('admin.ai-news.sources.terms.revoke', $s) }}">@csrf @method('DELETE')<button class="font-semibold text-[14px] min-h-[38px]">{{ t('প্রত্যাহার ও বন্ধ','Withdraw & switch off') }}</button></form></div>
    @else
      <form method="post" action="{{ route('admin.ai-news.sources.terms', $s) }}" class="grid gap-2">@csrf
        <label><span class="lbl">{{ t('শর্তাবলি যাচাইয়ের নোট (কোন পাতায় কী দেখেছেন)','Terms review note (which page, what it says)') }}</span><input name="terms_note" class="field" maxlength="500" required placeholder="{{ t('যেমন: ২৪/১১ তারিখে /terms পাতা দেখেছি; ব্যক্তিগত ও অবাণিজ্যিক... ','e.g. Checked /terms on 24 Nov; it says...') }}"></label>
        <label class="flex items-start gap-2 text-[14px]"><input type="checkbox" name="confirm" value="1" required class="w-5 h-5 mt-0.5 accent-[#0d0d0d]">{{ t('আমি এই সাইটের শর্তাবলি পড়েছি এবং শিরোনাম ও তথ্য গবেষণার জন্য স্বয়ংক্রিয় পাঠ এর সঙ্গে সাংঘর্ষিক নয় বলে নিশ্চিত হয়েছি, অথবা প্রকাশকের অনুমতি নিয়েছি।','I have read this site\'s terms and confirmed that automated reading of headlines and facts for research does not conflict with them, or I have the publisher\'s permission.') }}</label>
        <div><button class="btn-line !min-h-[40px]">{{ t('নিশ্চিত করুন','Confirm') }}</button></div>
      </form>
    @endif
  </div>
</section>
@endforeach

<section class="card p-5">
  <h2 class="font-display font-bold text-[19px] mb-3">{{ t('নতুন উৎস যোগ','Add a source') }}</h2>
  <form method="post" action="{{ route('admin.ai-news.sources.store') }}" class="grid md:grid-cols-[1fr_1.4fr_1.6fr_auto] gap-3 items-end">@csrf
    <label><span class="lbl">{{ t('নাম','Name') }}</span><input name="name" class="field" required maxlength="80"></label>
    <label><span class="lbl">{{ t('হোমপেজ','Homepage') }}</span><input name="homepage_url" class="field font-mono text-[14px]" required placeholder="https://"></label>
    <label><span class="lbl">{{ t('ফিড (ঐচ্ছিক)','Feed (optional)') }}</span><input name="feed_url" class="field font-mono text-[14px]" placeholder="https://"></label>
    <button class="btn-dark">{{ t('যোগ করুন','Add') }}</button>
  </form>
</section>
@endsection
