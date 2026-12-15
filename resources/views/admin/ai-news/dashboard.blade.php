@extends('admin.layout')
@section('title', t('এআই নিউজ','AI News'))
@section('main')
@include('admin.ai-news._tabs')
<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="card p-5"><p class="text-[14px] text-muted">{{ t('আজ সংগৃহীত শিরোনাম','Headlines found today') }}</p><p class="font-display font-bold text-[32px]">{{ bn($today) }}</p></div>
  <div class="card p-5"><p class="text-[14px] text-muted">{{ t('মোট সংগৃহীত','Total discovered') }}</p><p class="font-display font-bold text-[32px]">{{ bn($total) }}</p></div>
  <div class="card p-5"><p class="text-[14px] text-muted">{{ t('গবেষণার পাঠ্যসহ','With research text') }}</p><p class="font-display font-bold text-[32px]">{{ bn($withText) }}</p></div>
</div>

<section class="card p-5 mb-6 flex flex-wrap items-center gap-4">
  <div class="flex-1 min-w-[260px]">
    <h2 class="font-display font-bold text-[19px]">{{ t('এআই সংযোগ','AI connection') }}</h2>
    <p class="text-[14px] text-ink2 mt-1">@if ($aiConfigured) Anthropic · <span class="font-mono">{{ config('samyabadi.ai.model') }}</span> · {{ t('আজ বাকি','left today') }}: {{ bn($remaining) }} · {{ t('পর্যালোচনার অপেক্ষায়','awaiting review') }}: {{ bn($pending) }} @else {{ t('.env-এ AI_PROVIDER=anthropic ও ANTHROPIC_API_KEY দেওয়া নেই।','AI_PROVIDER=anthropic and ANTHROPIC_API_KEY are not set in .env.') }} @endif</p>
    @if ($aiCheck)<p class="mt-2 text-[14px] font-semibold {{ $aiCheck['ok'] ? 'text-[#13663a]' : 'text-brand' }}">{{ $aiCheck['message'] }}</p>@if (! $aiCheck['ok'] && $aiCheck['models'])<p class="text-[13px] text-muted font-mono break-all">{{ implode(', ', $aiCheck['models']) }}</p>@endif @endif
  </div>
  <form method="post" action="{{ route('admin.ai-news.ai-check') }}" data-busy>@csrf<button class="btn-dark">{{ t('সংযোগ পরীক্ষা (বিনা খরচে)','Test connection (free)') }}</button></form>
</section>

@php($pilotOn = \App\Services\AiNews\Autopilot::enabled())
<section class="card p-5 mb-6 flex flex-wrap items-center gap-4 border-l-4 {{ $pilotOn ? '!border-l-[#13663a]' : '!border-l-line' }}">
  <div class="flex-1 min-w-[260px]">
    <h2 class="font-display font-bold text-[19px]">{{ t('অটোপাইলট','Autopilot') }} <span class="pill ml-1 {{ $pilotOn ? 'bg-[#e3f4e8] text-[#13663a]' : 'bg-soft text-ink2' }}">{{ $pilotOn ? t('চালু','On') : t('বন্ধ','Off') }}</span></h2>
    <p class="text-[14px] text-ink2 mt-1">{{ t('নিজে থেকে শিরোনাম সংগ্রহ করে, একাধিক উৎসে থাকা খবর বেছে নেয়, এআই প্রতিবেদন লিখে খসড়া হিসেবে জমা দেয়। প্রকাশ করেন সম্পাদক।','Collects headlines, picks stories carried by several sources, writes AI reports and files them as drafts. An editor publishes.') }}</p>
    <p class="text-[14px] mt-2">{{ t('আজ তৈরি খসড়া','Drafts today') }}: <b>{{ bn($pilotDrafts) }}</b>@if ($pilotLast) · {{ t('শেষ চালানো','Last run') }}: {{ \App\Support\Bn::ago(\Illuminate\Support\Carbon::parse($pilotLast['at'])) }} ({{ t('খসড়া','drafts') }} {{ bn($pilotLast['drafts'] ?? 0) }}, {{ t('অপর্যাপ্ত','insufficient') }} {{ bn($pilotLast['insufficient'] ?? 0) }}@if (! empty($pilotLast['note'])), {{ $pilotLast['note'] }}@endif)@endif</p>
  </div>
  <a href="{{ route('admin.posts.index', ['status' => 'draft']) }}" class="btn-line">{{ t('খসড়া দেখুন','View drafts') }}</a>
  <form method="post" action="{{ route('admin.ai-news.autopilot') }}" data-busy>@csrf<button class="btn-red" @disabled(! $aiConfigured)>{{ t('এখনই চালান (২টি পর্যন্ত)','Run now (up to 2)') }}</button></form>
</section>

<section class="card mb-6">
  <h2 class="font-display font-bold text-[19px] px-5 pt-4 pb-3">{{ t('উৎসের অবস্থা','Sources') }}</h2>
  <div class="overflow-x-auto"><table class="tbl w-full min-w-[720px]"><thead><tr><th>{{ t('উৎস','Source') }}</th><th>{{ t('পরীক্ষা','Test') }}</th><th>{{ t('শর্তাবলি','Terms') }}</th><th>{{ t('চালু','On') }}</th><th>{{ t('আজ','Today') }}</th><th>{{ t('শেষ সংগ্রহ','Last discovery') }}</th></tr></thead><tbody>
  @foreach ($sources as $s)<tr>
    <td class="font-semibold">{{ $s->name }}<span class="block text-[13px] text-muted font-normal font-mono">{{ $s->homepage_url }}</span></td>
    <td>@include('admin.ai-news._status', ['s' => $s->last_test_status])</td>
    <td>@if ($s->terms_confirmed_at)<span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('যাচাই করা','Reviewed') }}</span>@else<span class="pill bg-soft text-ink2">{{ t('বাকি','Pending') }}</span>@endif</td>
    <td>{{ $s->is_active ? t('হ্যাঁ','Yes') : t('না','No') }}</td>
    <td>{{ bn($s->today_count) }}</td>
    <td class="text-[14px] text-muted">{{ $s->last_discovered_at ? \App\Support\Bn::ago($s->last_discovered_at) : '—' }}<span class="block">{{ $s->last_discover_status }}</span></td>
  </tr>@endforeach
  </tbody></table></div>
</section>

<div class="grid lg:grid-cols-2 gap-6">
  <section class="card p-5">
    <h2 class="font-display font-bold text-[19px] mb-3">{{ t('কাজের ধাপ','Workflow') }}</h2>
    <ol class="grid gap-2 text-[15px] list-decimal pl-5">
      <li>{{ t('উৎস যোগ ও পরীক্ষা করুন (robots.txt, ফিড, নমুনা খবর)।','Add and test sources (robots.txt, feed, sample article).') }} <span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('প্রস্তুত','Ready') }}</span></li>
      <li>{{ t('সাইটের ব্যবহারের শর্তাবলি পড়ে নিশ্চিত করুন, তারপর উৎস চালু করুন।','Read the site\'s terms, confirm, then switch the source on.') }} <span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('প্রস্তুত','Ready') }}</span></li>
      <li>{{ t('শিরোনাম সংগ্রহ ও গবেষণার জন্য তথ্য পড়া।','Collect headlines and read facts for research.') }} <span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('প্রস্তুত','Ready') }}</span></li>
      <li>{{ t('একাধিক উৎস মিলিয়ে যাচাই ও নিজস্ব বাংলা প্রতিবেদন লেখা (এআই)।','Cross-check sources and write an original Bangla report (AI).') }} @if ($aiConfigured)<span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('প্রস্তুত','Ready') }}</span>@else<span class="pill bg-[#fff4d6] text-[#7a5300]">{{ t('এপিআই কী দরকার','Needs an API key') }}</span>@endif</li>
      <li>{{ t('সম্পাদকের পর্যালোচনা, সম্পাদনা ও অনুমোদন; স্বয়ংক্রিয় প্রকাশ বন্ধ।','Editor review, editing and approval; auto-publish off.') }} <span class="pill bg-[#e3f4e8] text-[#13663a]">{{ t('প্রস্তুত','Ready') }}</span></li>
    </ol>
  </section>
  <form method="post" action="{{ route('admin.ai-news.settings') }}" class="card p-5 grid gap-3 content-start">@csrf @method('PUT')
    <h2 class="font-display font-bold text-[19px]">{{ t('কনফিগারেশন','Configuration') }}</h2>
    <label><span class="lbl">{{ t('গবেষণার পাঠ্য কত দিন রাখা হবে','Keep research text for (days)') }}</span><input type="number" name="retention_days" min="1" max="30" class="field" value="{{ \App\Models\Setting::get('ai_news_retention_days', '7') }}"></label>
    <p class="text-[13.5px] text-muted -mt-1">{{ t('উৎসের পূর্ণ লেখা সংরক্ষণাগারে থাকে না; এই সময় পরে মুছে যায়, শুধু শিরোনাম ও লিংক থাকে।','Source article text is not archived: it is deleted after this period; only headline and link remain.') }}</p>
    <label class="flex items-center gap-3 min-h-[40px]"><input type="hidden" name="auto_discover" value="0"><input type="checkbox" name="auto_discover" value="1" @checked(\App\Models\Setting::get('ai_news_auto_discover') === '1') class="w-5 h-5 accent-[#0d0d0d]"> {{ t('প্রতি ১৫ মিনিটে স্বয়ংক্রিয়ভাবে নতুন শিরোনাম সংগ্রহ','Collect new headlines automatically every 15 minutes') }}</label>
    <h3 class="font-semibold mt-2 pt-3 border-t border-line">{{ t('অটোপাইলট','Autopilot') }}</h3>
    <label class="flex items-center gap-3 min-h-[40px]"><input type="hidden" name="autopilot" value="0"><input type="checkbox" name="autopilot" value="1" @checked($pilotOn) class="w-5 h-5 accent-[#0d0d0d]"> {{ t('প্রতি ৩০ মিনিটে নিজে থেকে খবর বেছে এআই খসড়া তৈরি','Every 30 minutes, pick stories and create AI drafts automatically') }}</label>
    <div class="grid sm:grid-cols-3 gap-3">
      <label><span class="lbl">{{ t('প্রতিবারে খসড়া','Drafts per run') }}</span><input type="number" name="per_run" min="1" max="10" class="field" value="{{ \App\Models\Setting::get('ai_news_autopilot_per_run', '3') }}"></label>
      <label><span class="lbl">{{ t('ন্যূনতম উৎস','Minimum sources') }}</span><input type="number" name="min_sources" min="1" max="3" class="field" value="{{ \App\Models\Setting::get('ai_news_autopilot_min_sources', '2') }}"></label>
      <label><span class="lbl">{{ t('খবরের বয়স (ঘণ্টা)','Story age (hours)') }}</span><input type="number" name="max_age" min="1" max="48" class="field" value="{{ \App\Models\Setting::get('ai_news_autopilot_max_age', '12') }}"></label>
    </div>
    <p class="text-[13.5px] text-muted -mt-1">{{ t('দৈনিক সর্বোচ্চ সীমা .env-এর AI_DAILY_LIMIT ('.bn(config('samyabadi.ai.daily_limit')).')। ন্যূনতম উৎস ১ দিলে এক উৎসের খবরও লেখা হবে (যাচাই দুর্বল)।','The daily cap is AI_DAILY_LIMIT in .env ('.config('samyabadi.ai.daily_limit').'). With minimum sources 1, single-source stories are written too (weaker verification).') }}</p>
    <div><button class="btn-dark">{{ t('সংরক্ষণ','Save') }}</button></div>
  </form>
</div>
@endsection
