@extends('admin.layout')
@section('title', $post->exists ? t('খবর সম্পাদনা','Edit post') : t('নতুন খবর','New post'))
@section('main')
@php($me = auth()->user())
@php($canEditFields = !$post->exists || $me->can('update', $post))
@if ($post->exists)
<div class="card p-3.5 mb-5 flex flex-wrap items-center gap-3 text-[14.5px]">
  @include('admin.posts._status', ['s' => $post->status])
  <span>{{ t('লেখক','Author') }}: {{ $post->author->name }}</span>
  @if ($post->status->value === 'published')<a href="{{ $post->url() }}" class="font-semibold text-brand" target="_blank" rel="noopener">{{ t('সাইটে দেখুন','View on site') }} ↗</a>@endif
  @if ($post->review_note)<span class="pill bg-brand-tint text-brand-dark">{{ $post->review_note }}</span>@endif
</div>
@endif
<form id="post-form" method="post" enctype="multipart/form-data" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" data-editor-form>
@csrf @if ($post->exists) @method('PUT') @endif
<fieldset @disabled(! $canEditFields) class="grid xl:grid-cols-[minmax(0,1fr)_360px] gap-6">
  <div class="space-y-5">
    <section class="card p-5 space-y-4">
      <label class="block"><span class="lbl">{{ t('কিকার (ছোট শিরোনাম)','Kicker') }}</span><input name="kicker" class="field" maxlength="40" value="{{ old('kicker', $post->kicker) }}"></label>
      <div><div class="flex justify-between"><label class="lbl" for="ed-title">{{ t('শিরোনাম','Headline') }}</label><span id="tc" class="text-[13px] text-muted"></span></div>
        <textarea id="ed-title" name="title" required class="field !min-h-[84px] py-2 font-display font-bold !text-[22px] leading-snug" maxlength="160" data-count="tc">{{ old('title', $post->title) }}</textarea></div>
      <div><div class="flex justify-between"><label class="lbl" for="ed-dek">{{ t('সারসংক্ষেপ','Summary') }}</label><span id="dc" class="text-[13px] text-muted"></span></div>
        <textarea id="ed-dek" name="summary" class="field !min-h-[72px] py-2" maxlength="300" data-count="dc">{{ old('summary', $post->summary) }}</textarea></div>
    </section>
    <section class="card">
      <div class="flex flex-wrap gap-1 p-2 border-b border-line" role="toolbar" aria-label="{{ t('লেখার টুলবার','Formatting') }}">
        @foreach ([['bold','<b>ব</b>'],['italic','<i>ই</i>'],['formatBlock|h2','H2'],['formatBlock|blockquote','“ ”'],['insertUnorderedList','• '.t('তালিকা','List')],['removeFormat','✕']] as [$c, $l])
        @php($parts = explode('|', $c))<button type="button" data-cmd="{{ $parts[0] }}" @if(isset($parts[1])) data-val="{{ $parts[1] }}" @endif class="h-10 min-w-[40px] px-2.5 rounded-md hover:bg-soft text-[15px]">{!! $l !!}</button>
        @endforeach
        <span id="ed-words" class="ml-auto self-center text-[13px] text-muted px-2"></span>
      </div>
      <div id="ed-body" contenteditable="{{ $canEditFields ? 'true' : 'false' }}" role="textbox" aria-multiline="true" aria-label="{{ t('মূল লেখা','Body') }}" class="prose-bn font-serif text-[18px] leading-[1.85] p-5 sm:p-7 min-h-[380px] outline-none">{!! old('body', $post->body) !!}</div>
      <textarea name="body" id="ed-body-input" hidden>{{ old('body', $post->body) }}</textarea>
      <p class="px-5 pb-4 text-[13px] text-muted">{{ t('পেস্ট করলে শুধু লেখা আসে। সংরক্ষণের সময় সার্ভারে লেখা পরিষ্কার করা হয়।','Pasting keeps plain text only. Content is cleaned on the server when saved.') }}</p>
    </section>
    <section class="card p-5">
      <h2 class="font-display font-bold text-[18px] mb-3">{{ t('প্রধান ছবি','Featured image') }}</h2>
      <div class="grid sm:grid-cols-[240px_1fr] gap-4">
        @if ($post->exists)<x-ph :post="$post" />@else<div class="ph aspect-[16/9]"></div>@endif
        <div class="grid gap-3">
          <label><span class="lbl">{{ t('ছবি (JPG/PNG/WebP, সর্বোচ্চ ৮ এমবি)','Image (JPG/PNG/WebP, max 8 MB)') }}</span><input type="file" name="image" accept="image/jpeg,image/png,image/webp" class="text-[14px]"></label>
          <label><span class="lbl">{{ t('ক্যাপশন','Caption') }}</span><input name="image_caption" class="field" maxlength="200" value="{{ old('image_caption', $post->image_caption) }}"></label>
          <label><span class="lbl">{{ t('ছবি: কৃতজ্ঞতা','Photo credit') }}</span><input name="image_credit" class="field" maxlength="100" value="{{ old('image_credit', $post->image_credit ?? 'সাম্যবাদী') }}"></label>
        </div>
      </div>
    </section>
  </div>
  <div class="space-y-5">
    <section class="card p-5 space-y-3">
      <h2 class="font-display font-bold text-[18px]">{{ t('বিভাগ ও এলাকা','Section & place') }}</h2>
      <label class="block"><span class="lbl">{{ t('বিভাগ','Section') }}</span><select name="category_id" class="field" required>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id', $post->category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select></label>
      <label class="block"><span class="lbl">{{ t('উপবিভাগ','Subsection') }}</span><select name="subcategory_id" class="field"><option value="">—</option>@foreach ($categories as $c)@if($c->children->isNotEmpty())<optgroup label="{{ $c->name }}">@foreach ($c->children as $s)<option value="{{ $s->id }}" @selected(old('subcategory_id', $post->subcategory_id) == $s->id)>{{ $s->name }}</option>@endforeach</optgroup>@endif @endforeach</select></label>
      <label class="block"><span class="lbl">{{ t('এলাকা','Place') }}</span><select name="place_id" class="field"><option value="">—</option>
        @foreach ($divisions as $d)<optgroup label="{{ $d->name }}"><option value="{{ $d->id }}" @selected(old('place_id', $post->place_id) == $d->id)>{{ $d->name }} ({{ t('বিভাগ','division') }})</option>@foreach ($d->children as $z)<option value="{{ $z->id }}" @selected(old('place_id', $post->place_id) == $z->id)>{{ $z->name }}</option>@foreach ($z->children as $up)<option value="{{ $up->id }}" @selected(old('place_id', $post->place_id) == $up->id)>&nbsp;&nbsp;› {{ $up->name }}</option>@endforeach @endforeach</optgroup>@endforeach
      </select></label>
      <label class="block"><span class="lbl">{{ t('বাইলাইন','Byline') }}</span><input name="byline" class="field" maxlength="120" list="bylines" value="{{ old('byline', $post->byline) }}"><datalist id="bylines"><option value="{{ $me->name }}"><option value="নিজস্ব প্রতিবেদক"><option value="{{ $me->default_byline }}"></datalist></label>
    </section>
    @if ($me->canEdit())
    <section class="card p-5 space-y-3">
      <h2 class="font-display font-bold text-[18px]">{{ t('প্রচ্ছদ','Homepage') }}</h2>
      <label class="block"><span class="lbl">{{ t('প্রচ্ছদে পিন (৬ ঘণ্টা)','Pin to homepage (6 h)') }}</span><select name="pin_slot" class="field"><option value="">{{ t('পিন নয়','Not pinned') }}</option>@foreach ([0 => t('লিড','Lead'), 1 => t('শীর্ষ ১','Top 1'), 2 => t('শীর্ষ ২','Top 2'), 3 => t('শীর্ষ ৩','Top 3')] as $k => $v)<option value="{{ $k }}" @selected(old('pin_slot', $post->pin_slot) === $k)>{{ $v }}</option>@endforeach</select></label>
      <label class="flex items-center gap-3 min-h-[40px]"><input type="hidden" name="is_breaking" value="0"><input type="checkbox" name="is_breaking" value="1" @checked(old('is_breaking', $post->is_breaking)) class="w-5 h-5 accent-[#cf030b]"> {{ t('ব্রেকিং নিউজ (২ ঘণ্টা টিকারে)','Breaking news (2 h in ticker)') }}</label>
    </section>
    @endif
    @if ($canEditFields)<button class="btn-dark w-full">{{ $post->exists ? t('সংরক্ষণ','Save') : t('খসড়া সংরক্ষণ','Save draft') }}</button>@endif
  </div>
</fieldset>
</form>

@if ($post->exists)
<div class="grid xl:grid-cols-[minmax(0,1fr)_360px] gap-6 mt-6">
  <section class="card">
    <h2 class="font-display font-bold text-[18px] px-5 py-4 border-b border-line">{{ t('সংস্করণ ইতিহাস','Revision history') }}</h2>
    <ol>@foreach ($post->revisions()->with('user')->limit(20)->get() as $r)<li class="px-5 py-3 border-b border-line last:border-0 flex flex-wrap items-center gap-2 text-[14.5px]"><b>{{ $r->user?->name ?? t('স্বয়ংক্রিয়','System') }}</b><span class="text-muted">{{ $r->note }} · {{ \App\Support\Bn::ago($r->created_at) }}</span>
      @can('restoreRevision', $post)<form method="post" action="{{ route('admin.posts.restore', [$post, $r]) }}" class="ml-auto">@csrf<button class="font-semibold text-brand min-h-[36px]">{{ t('ফিরিয়ে আনুন','Restore') }}</button></form>@endcan</li>@endforeach</ol>
  </section>
  <section class="card p-5 space-y-3 self-start">
    <h2 class="font-display font-bold text-[18px]">{{ t('প্রকাশ','Publish') }}</h2>
    @can('submit', $post)<form method="post" action="{{ route('admin.posts.submit', $post) }}">@csrf<button class="btn-red w-full">{{ t('পর্যালোচনায় পাঠান','Submit for review') }}</button></form>@endcan
    @can('publish', $post)
      @if ($post->status->value !== 'published')<form method="post" action="{{ route('admin.posts.publish', $post) }}" enctype="multipart/form-data" data-card-form>@csrf<input type="file" name="card" hidden><button class="btn-red w-full">{{ t('এখনই প্রকাশ করুন','Publish now') }}</button><p class="text-[12.5px] text-muted mt-1">{{ t('প্রকাশের সময় ফটোকার্ড নিজে থেকেই তৈরি হবে।','The photocard is created automatically on publish.') }}</p></form>
      <form method="post" action="{{ route('admin.posts.schedule', $post) }}" class="grid grid-cols-[1fr_auto] gap-2">@csrf<label class="sr-only" for="sch">{{ t('সময়','Time') }}</label><input id="sch" name="scheduled_at" type="datetime-local" class="field !text-[15px]" required><button class="btn-line">{{ t('নির্ধারণ','Schedule') }}</button></form>@endif
      @if ($post->status->value === 'review')<form method="post" action="{{ route('admin.posts.return', $post) }}" class="grid gap-2">@csrf<label class="sr-only" for="note">{{ t('মন্তব্য','Note') }}</label><textarea id="note" name="note" class="field !min-h-[80px] py-2" required maxlength="500" placeholder="{{ t('কী ঠিক করতে হবে?','What needs fixing?') }}"></textarea><button class="btn-line">{{ t('মন্তব্যসহ ফেরত পাঠান','Return with note') }}</button></form>@endif
    @endcan
    <div class="border-t border-line pt-3">
      <h3 class="font-semibold text-[15px] mb-2">{{ t('ফটোকার্ড ১০৮০×১৩৫০','Photocard 1080×1350') }}</h3>
      @if ($post->photocard_path)@php($card = \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk', 'public'))->url($post->photocard_path))
        <img src="{{ $card }}" alt="" class="w-full max-w-[260px] rounded-md border border-line"><a href="{{ $card }}" download class="inline-flex mt-2 font-semibold text-brand min-h-[40px] items-center">{{ t('ডাউনলোড','Download') }}</a>
        @if ($post->facebook_post_id)<span class="pill bg-[#e3f4e8] text-[#13663a] ml-2">{{ t('ফেসবুকে পোস্ট হয়েছে','Posted to Facebook') }}</span>@endif
      @endif
      @can('update', $post)<form method="post" action="{{ route('admin.posts.photocard', $post) }}" enctype="multipart/form-data" data-card-form>@csrf<input type="file" name="card" hidden><button class="btn-line w-full">{{ $post->photocard_path ? t('আবার তৈরি করুন','Regenerate') : t('ফটোকার্ড তৈরি করুন','Create photocard') }}</button></form>@endcan
      <div id="card-src" hidden data-title="{{ $post->title }}" data-kicker="{{ $post->category->name }}" data-image="{{ $post->imageUrl() }}" data-logo="{{ asset('assets/img/logo.png') }}" data-date="{{ \App\Support\Bn::date($post->published_at ?? now()) }}"></div>
    </div>
    @can('delete', $post)<form method="post" action="{{ route('admin.posts.destroy', $post) }}">@csrf @method('DELETE')<button class="w-full min-h-[44px] text-[14.5px] font-semibold text-brand-dark">{{ t('ট্র্যাশে সরান','Move to trash') }}</button></form>@endcan
  </section>
</div>
@endif
@endsection
