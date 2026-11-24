@extends('admin.layout')
@section('title', t('ই-পেপার','E-paper'))
@section('main')
<form method="post" action="{{ route('admin.epaper.store') }}" enctype="multipart/form-data" class="card p-5 grid md:grid-cols-[200px_1fr_auto] gap-3 items-end">@csrf
  <label><span class="lbl">{{ t('তারিখ','Date') }}</span><input type="date" name="edition_date" class="field" required value="{{ now('Asia/Dhaka')->toDateString() }}"></label>
  <label><span class="lbl">{{ t('পিডিএফ (সর্বোচ্চ ৪০ এমবি)','PDF (max 40 MB)') }}</span><input type="file" name="pdf" accept="application/pdf" required class="text-[14px] block mt-2"></label>
  <button class="btn-red">{{ t('আপলোড','Upload') }}</button>
</form>
<p class="text-[13.5px] text-muted mt-2">{{ t('একই তারিখে আবার আপলোড করলে নতুনটি দেখাবে।','Uploading the same date again replaces what readers see.') }}</p>
<div class="card mt-6 overflow-x-auto"><table class="tbl w-full min-w-[520px]">
  <thead><tr><th>{{ t('তারিখ','Date') }}</th><th>{{ t('আকার','Size') }}</th><th>{{ t('আপলোড','Uploaded') }}</th><th></th></tr></thead>
  <tbody>@forelse ($editions as $e)<tr><td class="font-semibold">{{ \App\Support\Bn::date($e->edition_date) }}</td><td>{{ bn(number_format($e->size_bytes / 1048576, 1)) }} MB</td><td class="text-muted text-[14px]">{{ \App\Support\Bn::ago($e->updated_at) }}</td><td class="text-right"><a class="text-brand font-semibold" href="{{ route('epaper.date', $e->edition_date->toDateString()) }}" target="_blank" rel="noopener">{{ t('দেখুন','View') }}</a></td></tr>@empty<tr><td colspan="4" class="text-muted py-6">{{ t('এখনো কিছু নেই।','None yet.') }}</td></tr>@endforelse</tbody>
</table></div>
<div class="mt-4">{{ $editions->links() }}</div>
@endsection
