@extends('admin.layout')
@section('title', t('ড্যাশবোর্ড','Dashboard'))
@section('action')<a href="{{ route('admin.posts.create') }}" class="btn-red !min-h-[40px] !text-[14px] !px-3">+ <span class="hidden sm:inline">{{ t('নতুন খবর','New post') }}</span></a>@endsection
@section('main')
<div class="card p-4 mb-6 flex flex-wrap items-center gap-3 border-l-4 {{ $failed24h ? '!border-l-brand' : '!border-l-[#13663a]' }}">
  <p class="text-[15px] flex-1">{{ t('গত ২৪ ঘণ্টায় ব্যর্থ লগইন চেষ্টা:','Failed sign-ins in the last 24 hours:') }} <b>{{ bn($failed24h) }}</b></p>
  @can('admin')<a href="{{ route('admin.log') }}" class="font-semibold text-brand text-[15px]">{{ t('লগ দেখুন','View log') }} ›</a>@endcan
</div>
<div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
  @foreach ([[t('আজ প্রকাশিত','Published today'), $publishedToday], [t('পর্যালোচনার অপেক্ষায়','Waiting for review'), $inReview], [t('নির্ধারিত','Scheduled'), $scheduled]] as [$label, $n])
  <div class="card p-5"><p class="text-[14px] text-muted">{{ $label }}</p><p class="font-display font-extrabold text-[34px] leading-none mt-2">{{ bn($n) }}</p></div>
  @endforeach
</div>
@if ($aiDrafts->isNotEmpty())
<section class="card mt-6"><h2 class="font-display font-bold text-[19px] px-5 py-4 border-b border-line">{{ t('এআই খসড়া: দেখে প্রকাশ করুন বা মুছুন','AI drafts: review, then publish or delete') }} <span class="pill bg-soft text-ink2 ml-1">{{ bn($aiDrafts->count()) }}</span></h2>
  <ul>@foreach ($aiDrafts as $p)<li class="border-b border-line last:border-0 px-5 py-3.5 flex flex-wrap items-center gap-3">
    <div class="flex-1 min-w-[240px]"><a href="{{ route('admin.posts.edit', $p) }}" class="font-semibold hover:text-brand">{{ $p->title }}</a><span class="block text-[13.5px] text-muted">{{ $p->category->name }} · {{ \App\Support\Bn::ago($p->created_at) }} · {{ $p->review_note }}</span></div>
    <a href="{{ route('admin.posts.edit', $p) }}" class="btn-dark !min-h-[38px] !text-[14px]">{{ t('খুলুন','Open') }}</a>
    <form method="post" action="{{ route('admin.posts.destroy', $p) }}" onsubmit="return confirm('{{ t('খসড়াটি ট্র্যাশে যাবে।','This draft goes to the trash.') }}')">@csrf @method('DELETE')<button class="btn-line !min-h-[38px] !text-[14px]">{{ t('মুছুন','Delete') }}</button></form>
  </li>@endforeach</ul>
</section>
@endif
<div class="grid xl:grid-cols-2 gap-6 mt-6">
  <section class="card"><h2 class="font-display font-bold text-[19px] px-5 py-4 border-b border-line">{{ t('পর্যালোচনার অপেক্ষায়','Review queue') }}</h2>
    <ul>@forelse ($reviewQueue as $p)<li class="border-b border-line last:border-0 px-5 py-3.5"><a href="{{ route('admin.posts.edit', $p) }}" class="font-semibold hover:text-brand">{{ $p->title }}</a><span class="block text-[13.5px] text-muted">{{ $p->author->name }} · {{ $p->category->name }} · {{ \App\Support\Bn::ago($p->updated_at) }}</span></li>@empty<li class="px-5 py-6 text-muted">{{ t('কিছু অপেক্ষায় নেই।','Nothing waiting.') }}</li>@endforelse</ul></section>
  <section class="card"><h2 class="font-display font-bold text-[19px] px-5 py-4 border-b border-line">{{ t('আজ সর্বাধিক পঠিত','Most read today') }}</h2>
    <ol class="px-5">@forelse ($mostRead as $p)<li class="border-b border-line last:border-0 py-3 grid grid-cols-[28px_1fr_auto] gap-3"><span class="font-display font-extrabold text-[20px] text-brand">{{ bn($loop->iteration) }}</span><span class="text-[15px] font-semibold">{{ $p->title }}</span><span class="text-[13.5px] text-muted">{{ bn(number_format($p->views)) }}</span></li>@empty<li class="py-6 text-muted">—</li>@endforelse</ol></section>
</div>
@endsection
