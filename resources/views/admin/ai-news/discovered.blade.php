@extends('admin.layout')
@section('title', t('এআই নিউজ · সংগৃহীত','AI News · Discovered'))
@section('main')
@include('admin.ai-news._tabs')
<div class="flex flex-wrap items-end gap-3 mb-5">
  <form method="get" class="flex flex-wrap gap-3 items-end">
    <label><span class="lbl">{{ t('উৎস','Source') }}</span><select name="source" class="field"><option value="">{{ t('সব','All') }}</option>@foreach ($sources as $s)<option value="{{ $s->id }}" @selected(request('source') == $s->id)>{{ $s->name }}</option>@endforeach</select></label>
    <label><span class="lbl">{{ t('অবস্থা','Status') }}</span><select name="status" class="field">@foreach (['new' => t('নতুন','New'), 'ignored' => t('বাদ','Ignored'), 'used' => t('ব্যবহৃত','Used'), 'all' => t('সব','All')] as $k => $v)<option value="{{ $k }}" @selected($status === $k)>{{ $v }}</option>@endforeach</select></label>
    <button class="btn-line">{{ t('দেখান','Show') }}</button>
  </form>
  <div class="ml-auto flex flex-wrap gap-2">
    @foreach ($sources as $s)@if ($s->canDiscover())<form method="post" action="{{ route('admin.ai-news.discover', $s) }}" data-busy>@csrf<button class="btn-dark !min-h-[40px] !text-[14px]">{{ t('এখনই সংগ্রহ','Discover now') }}: {{ $s->name }}</button></form>@endif @endforeach
  </div>
</div>
@if ($sources->every(fn ($s) => ! $s->canDiscover()))<p class="card p-4 mb-5 text-[15px]">{{ t('কোনো উৎস চালু নেই। উৎস পাতায় শর্তাবলি নিশ্চিত করে, ফিড বেছে নিয়ে উৎস চালু করুন।','No source is switched on yet. On the Sources page, confirm terms, pick a feed and switch the source on.') }}</p>@endif
<form id="gen" method="post" action="{{ route('admin.ai-news.generate') }}" data-busy class="card p-4 mb-4 flex flex-wrap items-center gap-3">@csrf
  <p class="flex-1 text-[14px] text-ink2 min-w-[260px]">{{ t('একই ঘটনার ১–৬টি খবর বেছে নিন (ভালো হয় ভিন্ন ভিন্ন উৎস থেকে)। এআই তথ্য মিলিয়ে নিজস্ব প্রতিবেদন লিখবে; প্রকাশের আগে আপনি পর্যালোচনা করবেন।','Tick 1–6 reports about the same event (ideally from different sources). The AI cross-checks facts and writes an original report; you review it before anything is published.') }}</p>
  <button class="btn-red">{{ t('এআই প্রতিবেদন তৈরি','Write AI report') }}</button>
</form>
<section class="card"><div class="overflow-x-auto"><table class="tbl w-full min-w-[760px]"><thead><tr><th class="w-10"><span class="sr-only">{{ t('বাছাই','Select') }}</span></th><th>{{ t('শিরোনাম','Headline') }}</th><th>{{ t('উৎস','Source') }}</th><th>{{ t('প্রকাশ','Published') }}</th><th>{{ t('তথ্য','Text') }}</th><th></th></tr></thead><tbody>
@forelse ($items as $it)<tr>
  <td><input type="checkbox" name="items[]" value="{{ $it->id }}" form="gen" class="w-5 h-5 mt-1 accent-[#0d0d0d]" aria-label="{{ $it->title }}"></td>
  <td><a href="{{ route('admin.ai-news.item', $it) }}" class="font-semibold hover:underline">{{ $it->title }}</a>@if($it->summary)<span class="block text-[13.5px] text-muted line-clamp-2">{{ $it->summary }}</span>@endif</td>
  <td class="text-[14px] whitespace-nowrap">{{ $it->source->name }}</td>
  <td class="text-[14px] whitespace-nowrap">{{ $it->published_at ? \App\Support\Bn::ago($it->published_at) : '—' }}</td>
  <td class="text-[14px]">@if ($it->extracted_text)<span class="pill bg-[#e3f4e8] text-[#13663a]">{{ bn(mb_strlen($it->extracted_text)) }}</span>@elseif ($it->extracted_at)<span class="pill bg-soft text-ink2">{{ $it->extract_method }}</span>@else — @endif</td>
  <td class="text-right whitespace-nowrap"><form method="post" action="{{ route('admin.ai-news.item.status', $it) }}">@csrf @method('PUT')<input type="hidden" name="status" value="{{ $it->status === 'ignored' ? 'new' : 'ignored' }}"><button class="text-[14px] font-semibold min-h-[36px]">{{ $it->status === 'ignored' ? t('ফিরিয়ে আনুন','Restore') : t('বাদ দিন','Ignore') }}</button></form></td>
</tr>@empty<tr><td colspan="6" class="text-muted py-8">{{ t('কিছু পাওয়া যায়নি।','Nothing here yet.') }}</td></tr>@endforelse
</tbody></table></div></section>
<div class="mt-5">{{ $items->links() }}</div>
@endsection
