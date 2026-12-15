@extends('admin.layout')
@section('title', t('এআই নিউজ · পরীক্ষাগার','AI News · Testing lab'))
@section('main')
@include('admin.ai-news._tabs')
@php($names = ['homepage' => t('হোমপেজ','Homepage'), 'robots' => 'robots.txt', 'feed' => t('ফিড / সাইটম্যাপ','Feed / sitemap'), 'article' => t('নমুনা খবর থেকে তথ্য','Sample article extraction')])
<div class="grid xl:grid-cols-[260px_1fr] gap-6">
  <nav class="card p-2 h-fit" aria-label="{{ t('উৎস','Sources') }}">
    @foreach ($sources as $s)<a href="{{ route('admin.ai-news.testing', ['source' => $s->id]) }}" class="flex items-center justify-between gap-2 px-3 py-2.5 rounded-md {{ $current && $current->id === $s->id ? 'bg-soft font-semibold' : '' }}">{{ $s->name }} @include('admin.ai-news._status', ['s' => $s->last_test_status])</a>@endforeach
  </nav>
  <div>
  @if ($current)
    <section class="card mb-6">
      <div class="p-5 flex flex-wrap items-center gap-3 border-b border-line">
        <div class="flex-1"><h2 class="font-display font-bold text-[20px]">{{ $current->name }}</h2><p class="font-mono text-[13px] text-muted">{{ $current->homepage_url }}@if($current->feed_url) · {{ $current->feed_url }}@endif</p></div>
        <form method="post" action="{{ route('admin.ai-news.testing.run', $current) }}" data-busy>@csrf<button class="btn-red">{{ t('পরীক্ষা চালান','Run test') }}</button></form>
      </div>
      @php($r = $current->last_test_report)
      @if ($r)
        <p class="px-5 pt-4 text-[14px] text-muted">{{ t('শেষ পরীক্ষা','Last run') }}: {{ \App\Support\Bn::ago($current->last_test_at) }} · User-Agent: <span class="font-mono">{{ $r['user_agent'] }}</span></p>
        <ol class="p-5 grid gap-4">
        @foreach ($r['steps'] as $i => $st)
          <li class="border border-line rounded-md p-4">
            <div class="flex flex-wrap items-center gap-3"><span class="font-semibold">{{ bn($i + 1) }}. {{ $names[$st['key']] ?? $st['key'] }}</span>@include('admin.ai-news._status', ['s' => $st['status']])<span class="text-[14px] text-ink2">{{ $st['detail'] }}</span></div>
            @if ($st['key'] === 'robots' && ! empty($st['data']['sitemaps']))<p class="mt-2 text-[13px] text-muted break-all">Sitemaps: <span class="font-mono">{{ implode(' · ', $st['data']['sitemaps']) }}</span></p>@endif
            @if ($st['key'] === 'feed')
              <div class="overflow-x-auto mt-3"><table class="tbl w-full min-w-[640px]"><thead><tr><th>URL</th><th>{{ t('ধরন','Type') }}</th><th>{{ t('আইটেম','Items') }}</th><th>{{ t('সর্বশেষ','Newest') }}</th><th></th></tr></thead><tbody>
              @php($tried = collect($st['data']['tried'] ?? []))
              @foreach ($tried->where('usable', true) as $f)<tr><td class="font-mono text-[13px] break-all">{{ $f['url'] }}@if($f['note'])<span class="block text-muted">{{ $f['note'] }}</span>@endif</td><td>{{ $f['type'] ?? '—' }}</td><td>{{ bn($f['count']) }}</td><td class="text-[13px]">{{ $f['newest'] ? \App\Support\Bn::ago(\Illuminate\Support\Carbon::parse($f['newest'])) : '—' }}</td>
                <td>@if ($f['usable'] && $f['url'] !== $current->feed_url)<form method="post" action="{{ route('admin.ai-news.testing.feed', $current) }}">@csrf<input type="hidden" name="feed_url" value="{{ $f['url'] }}"><button class="font-semibold text-[14px] underline min-h-[36px]">{{ ($st['data']['suggested'] ?? null) === $f['url'] ? t('এটি ব্যবহার করুন (প্রস্তাবিত)','Use this (suggested)') : t('এটি ব্যবহার করুন','Use this') }}</button></form>@elseif ($f['url'] === $current->feed_url)<span class="pill bg-soft text-ink2">{{ t('ব্যবহৃত','In use') }}</span>@endif</td></tr>@endforeach
              </tbody></table></div>
              @if ($failed = $tried->where('usable', false)->values()->all())<details class="mt-2 text-[13.5px]"><summary class="cursor-pointer text-muted min-h-[32px]">{{ t('কাজ করেনি এমন ঠিকানা','Addresses that did not work') }} ({{ bn(count($failed)) }})</summary><ul class="mt-1 grid gap-1">@foreach ($failed as $f)<li class="font-mono break-all">{{ $f['url'] }} <span class="text-muted">— {{ $f['note'] }}</span></li>@endforeach</ul></details>@endif
            @endif
            @if ($st['key'] === 'article' && ! empty($st['data']['url']))
              <dl class="mt-3 grid sm:grid-cols-[150px_1fr] gap-x-4 gap-y-1 text-[14px]">
                <dt class="text-muted">URL</dt><dd class="font-mono text-[13px] break-all"><a href="{{ $st['data']['url'] }}" target="_blank" rel="noopener noreferrer" class="underline">{{ $st['data']['url'] }}</a></dd>
                <dt class="text-muted">{{ t('শিরোনাম','Headline') }}</dt><dd>{{ $st['data']['title'] ?? '—' }}</dd>
                <dt class="text-muted">{{ t('প্রকাশ','Published') }}</dt><dd>{{ ! empty($st['data']['published_at']) ? \App\Support\Bn::date(\Illuminate\Support\Carbon::parse($st['data']['published_at'])).' · '.\App\Support\Bn::clock(\Illuminate\Support\Carbon::parse($st['data']['published_at'])) : '—' }}</dd>
                <dt class="text-muted">{{ t('লেখক','Author') }}</dt><dd>{{ $st['data']['author'] ?? '—' }}</dd>
                <dt class="text-muted">{{ t('পদ্ধতি · দৈর্ঘ্য','Method · length') }}</dt><dd>{{ $st['data']['method'] ?? '—' }} · {{ bn($st['data']['chars'] ?? 0) }} {{ t('অক্ষর','chars') }}, {{ bn($st['data']['words'] ?? 0) }} {{ t('শব্দ','words') }}</dd>
                <dt class="text-muted">{{ t('শুরুর অংশ','Opening') }}</dt><dd class="text-ink2">{{ $st['data']['preview'] ?? '' }}…</dd>
              </dl>
            @endif
          </li>
        @endforeach
        </ol>
      @else
        <p class="p-5 text-muted">{{ t('এখনো পরীক্ষা হয়নি। “পরীক্ষা চালান” চাপুন; ৩০–৬০ সেকেন্ড লাগতে পারে।','Not tested yet. Press “Run test”; it can take 30–60 seconds.') }}</p>
      @endif
    </section>
  @endif

  <section class="card p-5">
    <h2 class="font-display font-bold text-[19px] mb-2">{{ t('যেকোনো খবরের লিংক পরীক্ষা','Test any article link') }}</h2>
    <form method="post" action="{{ route('admin.ai-news.testing.url') }}" class="flex flex-wrap gap-3" data-busy>@csrf<input name="url" type="url" required class="field flex-1 min-w-[260px] font-mono text-[14px]" placeholder="https://..." value="{{ $urlResult['url'] ?? '' }}"><button class="btn-dark">{{ t('তথ্য বের করুন','Extract') }}</button></form>
    @if ($urlResult)
      @if (! empty($urlResult['error']))<p class="mt-3 text-brand font-semibold">{{ $urlResult['error'] }}</p>
      @else<dl class="mt-4 grid sm:grid-cols-[150px_1fr] gap-x-4 gap-y-1 text-[14px]">
        <dt class="text-muted">{{ t('শিরোনাম','Headline') }}</dt><dd>{{ $urlResult['title'] ?? '—' }}</dd>
        <dt class="text-muted">{{ t('প্রকাশ','Published') }}</dt><dd>{{ ! empty($urlResult['published_at']) ? \App\Support\Bn::date(\Illuminate\Support\Carbon::parse($urlResult['published_at'])).' · '.\App\Support\Bn::clock(\Illuminate\Support\Carbon::parse($urlResult['published_at'])) : '—' }}</dd>
        <dt class="text-muted">{{ t('লেখক','Author') }}</dt><dd>{{ $urlResult['author'] ?? '—' }}</dd>
        <dt class="text-muted">{{ t('পদ্ধতি · দৈর্ঘ্য','Method · length') }}</dt><dd>{{ $urlResult['method'] }} · {{ bn($urlResult['chars']) }} {{ t('অক্ষর','chars') }}</dd>
        <dt class="text-muted">{{ t('শুরুর অংশ','Opening') }}</dt><dd class="text-ink2">{{ $urlResult['preview'] }}…</dd>
      </dl>@endif
    @endif
  </section>
  </div>
</div>
@endsection
