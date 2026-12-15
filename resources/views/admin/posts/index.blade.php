@extends('admin.layout')
@section('title', $review ? t('পর্যালোচনা','Review queue') : t('সব খবর','All posts'))
@section('action')<a href="{{ route('admin.posts.create') }}" class="btn-red !min-h-[40px] !text-[14px] !px-3">+ <span class="hidden sm:inline">{{ t('নতুন খবর','New post') }}</span></a>@endsection
@section('main')
<div class="card">
  @unless ($review)
  <div class="flex flex-wrap items-center gap-2 p-4 border-b border-line">
    @foreach (['' => t('সব','All'), 'draft' => t('খসড়া','Drafts'), 'review' => t('পর্যালোচনায়','In review'), 'returned' => t('ফেরত','Returned'), 'scheduled' => t('নির্ধারিত','Scheduled'), 'published' => t('প্রকাশিত','Published')] as $k => $label)
      <a href="{{ route('admin.posts.index', array_filter(['status' => $k])) }}" class="h-10 inline-flex items-center px-3 rounded-md text-[14.5px] font-semibold {{ ($status ?? '') === $k ? 'bg-ink text-white' : 'hover:bg-soft' }}">{{ $label }}</a>
    @endforeach
    <form class="ml-auto flex gap-2 w-full lg:w-auto"><input type="hidden" name="status" value="{{ $status }}"><label class="sr-only" for="pq">{{ t('খুঁজুন','Search') }}</label><input id="pq" name="q" value="{{ request('q') }}" class="field !min-h-[40px] !text-[15px] flex-1" placeholder="{{ t('শিরোনাম খুঁজুন','Search titles') }}"><button class="btn-line !min-h-[40px]">{{ t('খুঁজুন','Search') }}</button></form>
  </div>
  @endunless
  <div class="overflow-x-auto relative"><table class="tbl w-full min-w-[720px]">
    <thead><tr><th>{{ t('শিরোনাম','Title') }}</th><th>{{ t('বিভাগ','Section') }}</th><th>{{ t('লেখক','Author') }}</th><th>{{ t('অবস্থা','Status') }}</th><th>{{ t('হালনাগাদ','Updated') }}</th></tr></thead>
    <tbody>@forelse ($posts as $p)
      <tr><td class="max-w-[420px]"><a href="{{ route('admin.posts.edit', $p) }}" class="font-semibold hover:text-brand">{{ $p->title }}</a>@if ($p->status->value === 'draft' && str_starts_with($p->review_note ?? '', 'এআই খসড়া'))<span class="block text-[13px] text-muted mt-1">{{ $p->review_note }}</span>@endif @if($p->status->value === 'returned' && $p->review_note)<span class="block text-[13px] text-brand-dark mt-1">{{ $p->review_note }}</span>@endif</td>
        <td class="whitespace-nowrap">{{ $p->category->name }}</td><td class="whitespace-nowrap text-[14px]">{{ $p->author->name }}</td>
        <td>@include('admin.posts._status', ['s' => $p->status])</td><td class="whitespace-nowrap text-[14px] text-muted">{{ \App\Support\Bn::ago($p->updated_at) }}</td></tr>
    @empty<tr><td colspan="5" class="text-muted py-8">{{ t('কোনো খবর নেই।','No posts.') }}</td></tr>@endforelse</tbody>
  </table></div>
  <div class="p-4">{{ $posts->links() }}</div>
</div>
@endsection
