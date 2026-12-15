@extends('admin.layout')
@section('title', t('এআই প্রতিবেদন পর্যালোচনা','Review AI report'))
@section('main')
@include('admin.ai-news._tabs')
@php($r = $report)
@php($open = $r->status === 'needs_review')
@php($conf = ['high' => [t('উচ্চ','High'), 'bg-[#e3f4e8] text-[#13663a]'], 'medium' => [t('মাঝারি','Medium'), 'bg-[#fff4d6] text-[#7a5300]'], 'low' => [t('নিম্ন','Low'), 'bg-brand-tint text-brand'], 'insufficient' => [t('অপর্যাপ্ত','Insufficient'), 'bg-soft text-ink2']])
<div class="flex flex-wrap items-center gap-3 mb-5 text-[14px]">
  <span class="font-semibold">#{{ bn($r->id) }}</span>
  @if ($r->confidence)<span class="pill {{ $conf[$r->confidence][1] ?? '' }}">{{ t('আস্থা','Confidence') }}: {{ $conf[$r->confidence][0] ?? $r->confidence }}</span>@endif
  <span class="text-muted">{{ $r->model }} · {{ bn($r->input_tokens + $r->output_tokens) }} tokens · {{ \App\Support\Bn::ago($r->created_at) }} · {{ $r->creator?->name }}</span>
  @if ($r->reviewed_at)<span class="text-muted">· {{ $r->status === 'approved' ? t('অনুমোদন','Approved') : t('বাতিল','Rejected') }}: {{ $r->reviewer?->name }}, {{ \App\Support\Bn::ago($r->reviewed_at) }}</span>@endif
  @if ($r->post)<a href="{{ route('admin.posts.edit', $r->post) }}" class="btn-line !min-h-[38px] ml-auto">{{ t('খসড়াটি খুলুন','Open the draft') }}</a>@endif
</div>

@if ($r->status === 'failed')<div class="card p-5 border-l-4 !border-l-brand mb-6"><p class="font-semibold">{{ t('তৈরি করা যায়নি','Generation failed') }}</p><p class="text-ink2 mt-1 font-mono text-[14px]">{{ $r->error }}</p></div>@endif
@if ($r->status === 'insufficient')<div class="card p-5 border-l-4 !border-l-[#7a5300] mb-6"><p class="font-semibold">{{ t('এআই জানিয়েছে: যাচাইযোগ্য তথ্য যথেষ্ট নয়, তাই প্রতিবেদন লেখা হয়নি।','The AI reported that the evidence is not sufficient, so no report was written.') }}</p><p class="text-ink2 mt-1">{{ $r->confidence_reason }}</p></div>@endif

<div class="grid xl:grid-cols-[1.3fr_1fr] gap-6 items-start">
  <div class="grid gap-6">
  @if ($r->warnings)<section class="card p-5 border-l-4 !border-l-brand"><h2 class="font-semibold mb-2">{{ t('সম্পাদকীয় সতর্কতা','Editorial warnings') }}</h2><ul class="list-disc pl-5 grid gap-1 text-[15px]">@foreach ($r->warnings as $w)<li>{{ $w }}</li>@endforeach</ul></section>@endif

  @if ($r->body)
  <form method="post" action="{{ route('admin.ai-news.report.update', $r) }}" class="card p-5 grid gap-3">@csrf @method('PUT')
    <h2 class="font-display font-bold text-[19px]">{{ t('প্রতিবেদন','Report') }}</h2>
    <label><span class="lbl">{{ t('শিরোনাম','Headline') }}</span><input name="headline" class="field font-display font-bold text-[19px]" maxlength="160" value="{{ old('headline', $r->headline) }}" @disabled(! $open)></label>
    <label><span class="lbl">{{ t('সংক্ষেপ','Summary') }}</span><textarea name="summary" rows="2" maxlength="300" class="field py-2" @disabled(! $open)>{{ old('summary', $r->summary) }}</textarea></label>
    <label><span class="lbl">{{ t('মূল লেখা (অনুচ্ছেদের মাঝে একটি ফাঁকা লাইন)','Body (blank line between paragraphs)') }}</span><textarea name="body" rows="14" class="field py-3 leading-7 font-serif" @disabled(! $open)>{{ old('body', implode("\n\n", $r->body ?? [])) }}</textarea></label>
    @if ($open)<div><button class="btn-dark">{{ t('সংরক্ষণ ও আবার যাচাই','Save & re-check') }}</button></div>@endif
  </form>
  @endif

  @if ($c = $r->copy_check)
  <section class="card p-5 {{ $c['flagged'] ? 'border-l-4 !border-l-brand' : '' }}">
    <h2 class="font-semibold">{{ t('অনুলিপি যাচাই','Copy check') }} <span class="pill ml-2 {{ $c['flagged'] ? 'bg-brand-tint text-brand' : 'bg-[#e3f4e8] text-[#13663a]' }}">{{ $c['flagged'] ? t('মিল পাওয়া গেছে','Matches found') : t('পরিষ্কার','Clean') }}</span></h2>
    <p class="text-[14px] text-muted mt-1">{{ t('উৎসের লেখার সঙ্গে টানা '.bn($c['window']).' বা তার বেশি শব্দের মিল খোঁজা হয়েছে।','Looked for runs of '.$c['window'].'+ words identical to a source.') }} {{ t('মিলে যাওয়া শব্দ','Shared words') }}: {{ bn($c['shared_percent']) }}%</p>
    @if ($c['passages'])<ul class="mt-3 grid gap-2">@foreach ($c['passages'] as $p)<li class="bg-brand-tint rounded-md px-3 py-2 text-[15px]">{{ $p }}</li>@endforeach</ul>@endif
    @if ($c['flagged'] && $open)
      <div class="mt-4 flex flex-wrap items-center gap-3">
        <form method="post" action="{{ route('admin.ai-news.report.revise', $r) }}" data-busy>@csrf<button class="btn-red">{{ t('এআই দিয়ে মিল থাকা অংশ পুনর্লিখন','Rewrite matching parts with AI') }}</button></form>
        <span class="text-[13.5px] text-muted">{{ t('ঐচ্ছিক। অথবা ওপরের লেখায় অংশগুলো নিজে বদলে “সংরক্ষণ ও আবার যাচাই” চাপুন।','Optional. Or change them yourself above and press “Save & re-check”.') }}</span>
      </div>
    @endif
  </section>
  @endif

  @if ($open)
  <section class="card p-5 grid gap-4">
    <form method="post" action="{{ route('admin.ai-news.report.approve', $r) }}" class="grid gap-3">@csrf
      <h2 class="font-semibold">{{ t('অনুমোদন','Approve') }}</h2>
      <label><span class="lbl">{{ t('বিভাগ','Section') }}</span><select name="category" class="field">@foreach ($categories as $cat)<option value="{{ $cat->slug }}" @selected($cat->slug === ($r->suggested_category ?? 'national'))>{{ $cat->name }}</option>@endforeach</select></label>
      <label class="flex items-start gap-2 text-[14px]"><input type="checkbox" name="reviewed" value="1" required class="w-5 h-5 mt-0.5 accent-[#0d0d0d]">{{ t('আমি প্রতিবেদনটি পড়েছি, উৎসের সঙ্গে তথ্য মিলিয়েছি এবং সতর্কতাগুলো বিবেচনা করেছি।','I have read the report, checked the facts against the sources and considered the warnings.') }}</label>
      @if ($c['flagged'] ?? false)
        <p class="rounded-md bg-brand-tint text-brand font-semibold px-3 py-2.5 text-[14.5px]">{{ t('সতর্কতা: অনুলিপি যাচাইয়ে উৎসের সঙ্গে হুবহু মিল আছে ('.bn($c['shared_percent']).'%)। অনুমোদন দেওয়া যাবে; সিদ্ধান্ত সম্পাদকের, এবং তা নিরাপত্তা লগে লেখা থাকবে।','Warning: the copy check found text identical to a source ('.$c['shared_percent'].'%). You can still approve; the decision is the editor\'s and is recorded in the security log.') }}</p>
      @endif
      <div><button class="btn-red">{{ t('অনুমোদন দিয়ে খসড়া তৈরি','Approve → create draft post') }}</button></div>
      <p class="text-[13px] text-muted">{{ t('অনুমোদনে সরাসরি প্রকাশ হয় না; খসড়া হিসেবে নিউজরুমে যাবে, সেখানে ছবি যোগ করে প্রকাশ করবেন।','Approving does not publish: it creates a newsroom draft where you add a photo and publish.') }}</p>
    </form>
    <form method="post" action="{{ route('admin.ai-news.report.reject', $r) }}" class="flex flex-wrap gap-3 border-t border-line pt-4">@csrf
      <input name="note" class="field flex-1 min-w-[220px]" maxlength="500" placeholder="{{ t('বাতিলের কারণ (ঐচ্ছিক)','Reason (optional)') }}"><button class="btn-line">{{ t('বাতিল','Reject') }}</button>
    </form>
  </section>
  @elseif (in_array($r->status, ['insufficient', 'failed'], true))
    <form method="post" action="{{ route('admin.ai-news.report.reject', $r) }}">@csrf<button class="btn-line">{{ t('সংরক্ষণাগারে সরান','Move to archive') }}</button></form>
  @endif
  </div>

  <div class="grid gap-6">
    <section class="card p-5">
      <h2 class="font-semibold mb-3">{{ t('উৎস','Sources') }}</h2>
      <ol class="grid gap-4">@foreach ($r->sources ?? [] as $s)<li class="border border-line rounded-md p-3">
        <p class="text-[14px]"><span class="font-semibold">[{{ bn($s['n']) }}] {{ $s['name'] }}</span> · {{ ! empty($s['published_at']) ? \App\Support\Bn::date(\Illuminate\Support\Carbon::parse($s['published_at'])) : t('তারিখ নেই','no date') }}</p>
        <p class="font-semibold mt-1">{{ $s['headline'] }}</p>
        <a href="{{ $s['url'] }}" target="_blank" rel="noopener noreferrer" class="font-mono text-[12.5px] underline break-all">{{ $s['url'] }}</a>
        @if ($s['facts'])<ul class="mt-2 list-disc pl-5 text-[14px] text-ink2 grid gap-0.5">@foreach ($s['facts'] as $f)<li>{{ $f }}</li>@endforeach</ul>@endif
      </li>@endforeach
      @if (! $r->sources)@foreach ($r->items as $it)<li class="text-[14px]">{{ $it->source->name }} · <a href="{{ $it->url }}" target="_blank" rel="noopener noreferrer" class="underline">{{ $it->title }}</a></li>@endforeach @endif
      </ol>
    </section>
    @if ($r->key_facts)<section class="card p-5"><h2 class="font-semibold mb-2">{{ t('মূল তথ্য ও সমর্থনকারী উৎস','Key facts and supporting sources') }}</h2><ul class="grid gap-2 text-[15px]">@foreach ($r->key_facts as $f)<li class="flex gap-3"><span class="flex-1">{{ $f['fact'] ?? '' }}</span><span class="whitespace-nowrap">@foreach ((array) ($f['sources'] ?? []) as $n)<span class="pill {{ count((array) $f['sources']) > 1 ? 'bg-[#e3f4e8] text-[#13663a]' : 'bg-soft text-ink2' }} ml-1">{{ bn($n) }}</span>@endforeach</span></li>@endforeach</ul></section>@endif
    @if ($r->single_source_claims)<section class="card p-5"><h2 class="font-semibold mb-2">{{ t('শুধু একটি উৎসে পাওয়া তথ্য','Reported by only one source') }}</h2><ul class="list-disc pl-5 grid gap-1 text-[15px]">@foreach ($r->single_source_claims as $c)<li>{{ $c['claim'] ?? '' }} <span class="pill bg-soft text-ink2">{{ bn($c['source'] ?? '?') }}</span></li>@endforeach</ul></section>@endif
    @if ($r->conflicts)<section class="card p-5"><h2 class="font-semibold mb-2">{{ t('পরস্পরবিরোধী তথ্য','Conflicting information') }}</h2><ul class="grid gap-2 text-[15px]">@foreach ($r->conflicts as $c)<li><span class="font-semibold">{{ $c['topic'] ?? '' }}:</span> {{ $c['details'] ?? '' }}</li>@endforeach</ul></section>@endif
    @if ($r->unverified_claims)<section class="card p-5"><h2 class="font-semibold mb-2">{{ t('যাচাই হয়নি এমন দাবি','Unverified claims') }}</h2><ul class="list-disc pl-5 grid gap-1 text-[15px]">@foreach ($r->unverified_claims as $c)<li>{{ $c }}</li>@endforeach</ul></section>@endif
    @if ($r->confidence_reason && $r->status !== 'insufficient')<section class="card p-5"><h2 class="font-semibold mb-1">{{ t('আস্থার কারণ','Why this confidence') }}</h2><p class="text-[15px] text-ink2">{{ $r->confidence_reason }}</p></section>@endif
    @if ($r->review_note)<section class="card p-5"><h2 class="font-semibold mb-1">{{ t('পর্যালোচকের নোট','Reviewer note') }}</h2><p class="text-[15px]">{{ $r->review_note }}</p></section>@endif
  </div>
</div>
@endsection
