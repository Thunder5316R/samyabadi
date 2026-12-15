@extends('admin.layout')
@section('title', t('সংগৃহীত খবর','Discovered item'))
@section('main')
@include('admin.ai-news._tabs')
<article class="card p-5 max-w-[900px]">
  <p class="text-[14px] text-muted">{{ $item->source->name }} · {{ $item->published_at ? \App\Support\Bn::date($item->published_at).' · '.\App\Support\Bn::clock($item->published_at) : t('তারিখ নেই','No date') }}@if($item->author) · {{ $item->author }}@endif</p>
  <h2 class="font-display font-bold text-[24px] leading-snug mt-1">{{ $item->title }}</h2>
  <p class="mt-2 font-mono text-[13px] break-all"><a href="{{ $item->url }}" target="_blank" rel="noopener noreferrer" class="underline">{{ $item->url }}</a></p>
  @if ($item->summary)<p class="mt-4 text-ink2">{{ $item->summary }}</p>@endif
  <div class="mt-5 flex flex-wrap gap-3 items-center">
    <form method="post" action="{{ route('admin.ai-news.item.extract', $item) }}" data-busy>@csrf<button class="btn-line !min-h-[40px]">{{ $item->extracted_at ? t('আবার পড়ুন','Read again') : t('তথ্যের জন্য পড়ুন','Read for facts') }}</button></form>
    @if ($item->extracted_at)<span class="text-[14px] text-muted">{{ $item->extract_method }} · {{ \App\Support\Bn::ago($item->extracted_at) }}</span>@endif
  </div>
  <form method="post" action="{{ route('admin.ai-news.generate') }}" data-busy class="mt-6 border-t border-line pt-4">@csrf
    <h3 class="font-semibold mb-2">{{ t('এআই প্রতিবেদনের জন্য উৎস বাছাই','Choose sources for an AI report') }}</h3>
    <label class="flex items-start gap-3 py-1.5"><input type="checkbox" name="items[]" value="{{ $item->id }}" checked class="w-5 h-5 mt-0.5 accent-[#0d0d0d]"><span>{{ $item->source->name }} · {{ $item->title }}</span></label>
    @forelse ($related as $o)<label class="flex items-start gap-3 py-1.5"><input type="checkbox" name="items[]" value="{{ $o->id }}" @checked($o->source_id !== $item->source_id) class="w-5 h-5 mt-0.5 accent-[#0d0d0d]"><span>{{ $o->source->name }} · <a href="{{ route('admin.ai-news.item', $o) }}" class="underline">{{ $o->title }}</a> <span class="text-[13px] text-muted">({{ t('মিল','match') }} {{ bn((int) round($o->score * 100)) }}%)</span></span></label>
    @empty<p class="text-[14px] text-muted">{{ t('অন্য উৎসে একই খবর খুঁজে পাওয়া যায়নি। একটি উৎস থেকে লিখলে সতর্কতা দেখাবে।','No matching story found in other sources. A single-source report will carry a warning.') }}</p>@endforelse
    <button class="btn-red mt-3">{{ t('এআই প্রতিবেদন তৈরি','Write AI report') }}</button>
  </form>
  @if ($reports->isNotEmpty())<p class="mt-4 text-[14px]">{{ t('এই খবর থেকে তৈরি প্রতিবেদন','Reports using this item') }}: @foreach ($reports as $rp)<a href="{{ route('admin.ai-news.report', $rp) }}" class="underline mr-2">#{{ bn($rp->id) }}</a>@endforeach</p>@endif
  @if ($item->extracted_text)
    <section class="mt-6 border-t border-line pt-4">
      <h3 class="font-semibold mb-1">{{ t('গবেষণার পাঠ্য (শুধু অভ্যন্তরীণ, প্রকাশের জন্য নয়)','Research text (internal only, not for publication)') }}</h3>
      <p class="text-[13px] text-muted mb-3">{{ t('এটি উৎসের লেখা; হুবহু বা সামান্য বদলে প্রকাশ করা যাবে না। নির্ধারিত দিন পর স্বয়ংক্রিয়ভাবে মুছে যাবে।','This is the source\'s own writing: never publish it verbatim or lightly reworded. It is deleted automatically after the retention period.') }}</p>
      <div class="text-[15px] leading-7 text-ink2 whitespace-pre-line max-h-[60vh] overflow-y-auto">{{ $item->extracted_text }}</div>
    </section>
  @endif
</article>
@endsection
