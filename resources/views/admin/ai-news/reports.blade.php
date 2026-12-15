@extends('admin.layout')
@section('title', $view === 'archive' ? t('এআই নিউজ · সংরক্ষণাগার','AI News · Archive') : t('এআই নিউজ · প্রতিবেদন','AI News · Reports'))
@section('main')
@include('admin.ai-news._tabs')
@php($labels = ['needs_review' => [t('পর্যালোচনা বাকি','Needs review'), 'bg-[#fff4d6] text-[#7a5300]'], 'insufficient' => [t('তথ্য অপর্যাপ্ত','Insufficient evidence'), 'bg-soft text-ink2'], 'failed' => [t('ব্যর্থ','Failed'), 'bg-brand-tint text-brand'], 'approved' => [t('অনুমোদিত','Approved'), 'bg-[#e3f4e8] text-[#13663a]'], 'drafted' => [t('অটোপাইলট খসড়া','Autopilot draft'), 'bg-[#e3f4e8] text-[#13663a]'], 'rejected' => [t('বাতিল','Rejected'), 'bg-soft text-ink2']])
<section class="card"><div class="overflow-x-auto"><table class="tbl w-full min-w-[760px]"><thead><tr><th>{{ t('শিরোনাম','Headline') }}</th><th>{{ t('উৎস','Sources') }}</th><th>{{ t('অবস্থা','Status') }}</th><th>{{ t('আস্থা','Confidence') }}</th><th>{{ t('তৈরি','Created') }}</th></tr></thead><tbody>
@forelse ($reports as $r)<tr>
  <td><a href="{{ route('admin.ai-news.report', $r) }}" class="font-semibold hover:underline">{{ $r->headline ?? ($r->items->first()?->title ?? '#'.$r->id) }}</a>@if($r->post)<span class="block text-[13px] text-muted">{{ t('খসড়া','Post') }} #{{ bn($r->post->id) }} · {{ $r->post->status->value ?? $r->post->status }}</span>@endif</td>
  <td class="text-[14px]">{{ $r->items->pluck('source.name')->unique()->implode(', ') }}</td>
  <td><span class="pill {{ $labels[$r->status][1] ?? '' }}">{{ $labels[$r->status][0] ?? $r->status }}</span></td>
  <td class="text-[14px]">{{ $r->confidence ?? '—' }}</td>
  <td class="text-[14px] whitespace-nowrap">{{ \App\Support\Bn::ago($r->created_at) }}<span class="block text-muted">{{ $r->creator?->name }}</span></td>
</tr>@empty<tr><td colspan="5" class="text-muted py-8">{{ $view === 'archive' ? t('এখনো কিছু নেই।','Nothing yet.') : t('সংগৃহীত খবর পাতায় খবর বেছে “এআই প্রতিবেদন তৈরি” চাপুন।','Pick items on the Discovered page and press “Write AI report”.') }}</td></tr>@endforelse
</tbody></table></div></section>
<div class="mt-5">{{ $reports->links() }}</div>
@endsection
