@extends('layouts.site')
@section('title', 'আমার এলাকার খবর | সাম্যবাদী')
@section('main')
<div class="wrap pt-7">
  <h1 class="font-display font-extrabold text-[34px] sm:text-[40px] leading-tight flex items-center gap-3"><x-icon name="pin" class="w-8 h-8 text-brand" />আমার এলাকার খবর</h1>
  <form action="{{ route('location') }}" class="mt-5 p-4 rounded-xl bg-soft flex flex-wrap gap-3 items-end">
    <label class="flex-1 min-w-[240px]"><span class="lbl">বিভাগ বা জেলা</span>
      <select name="place" class="field">
        <option value="">— বেছে নিন —</option>
        @foreach ($tree as $d)<optgroup label="{{ $d->name }} বিভাগ"><option value="{{ $d->id }}" @selected($place?->id === $d->id)>পুরো {{ $d->name }} বিভাগ</option>@foreach ($d->children as $z)<option value="{{ $z->id }}" @selected($place?->id === $z->id)>{{ $z->name }}</option>@endforeach</optgroup>@endforeach
      </select></label>
    <button class="btn-dark">দেখুন</button>
  </form>
  @if ($place && $place->level === 'district' && $place->children->isNotEmpty())
    <div class="flex flex-wrap gap-2 mt-3">@foreach ($place->children as $u)<a href="{{ route('location', ['place' => $u->id]) }}" class="h-9 inline-flex items-center px-3 rounded-md border border-line font-semibold text-[14.5px]">{{ $u->name }}</a>@endforeach</div>
  @endif
  @if ($posts)
    <h2 class="font-display font-bold text-[22px] border-b-2 border-ink pb-2 mt-8">{{ $place->name }}: {{ bn($posts->total()) }}টি খবর</h2>
    <ul>@forelse ($posts as $s)<li class="border-b border-line"><x-row :post="$s" size="text-[18px]" /></li>@empty<li class="py-10 text-muted">এই এলাকার কোনো খবর এখনো নেই।</li>@endforelse</ul>
    {{ $posts->links() }}
  @endif
</div>
@endsection
