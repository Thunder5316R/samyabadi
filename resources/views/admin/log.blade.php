@extends('admin.layout')
@section('title', t('নিরাপত্তা লগ','Security log'))
@section('main')
<p class="text-ink2 mb-4">{{ t('লগ পরিবর্তন বা মুছে ফেলা যায় না।','The log cannot be edited or deleted.') }} <a class="font-semibold text-brand" href="{{ route('admin.log', ['severity' => 'warn']) }}">{{ t('শুধু সতর্কতা','Warnings only') }}</a></p>
<div class="card overflow-x-auto"><table class="tbl w-full min-w-[760px]">
  <thead><tr><th>{{ t('সময়','Time') }}</th><th>{{ t('ঘটনা','Event') }}</th><th>{{ t('কে','Who') }}</th><th>IP</th></tr></thead>
  <tbody>@foreach ($logs as $l)<tr><td class="whitespace-nowrap text-[14px] text-muted">{{ \App\Support\Bn::ago($l->created_at) }}</td><td><span class="pill {{ $l->severity === 'warn' ? 'bg-brand-tint text-brand-dark' : 'bg-soft text-ink2' }} mr-2">{{ $l->severity }}</span><span class="font-mono text-[14px]">{{ $l->event }}</span>@if($l->meta)<span class="block text-[13px] text-muted font-mono break-all">{{ json_encode($l->meta, JSON_UNESCAPED_UNICODE) }}</span>@endif</td><td class="text-[14.5px]">{{ $l->user?->name ?? '—' }}</td><td class="font-mono text-[13.5px] text-muted">{{ $l->ip }}</td></tr>@endforeach</tbody>
</table></div>
<div class="mt-4">{{ $logs->links() }}</div>
@endsection
