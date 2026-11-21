@extends('admin.layout')
@section('title', t('বিভাগ ও উপবিভাগ','Sections'))
@section('main')
<form method="post" action="{{ route('admin.categories.store') }}" class="card p-4 mb-5 grid sm:grid-cols-[1fr_1fr_1fr_auto] gap-3 items-end">@csrf
  <label><span class="lbl">{{ t('নাম','Name') }}</span><input name="name" class="field" required maxlength="60"></label>
  <label><span class="lbl">{{ t('স্লাগ (ইংরেজি)','Slug') }}</span><input name="slug" class="field font-mono" required pattern="[a-z0-9-]+" maxlength="60"></label>
  <label><span class="lbl">{{ t('মূল বিভাগ','Parent') }}</span><select name="parent_id" class="field"><option value="">—</option>@foreach ($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach</select></label>
  <button class="btn-dark">{{ t('যোগ করুন','Add') }}</button>
</form>
<ul class="space-y-3">@foreach ($categories as $c)
  <li class="card p-4"><div class="flex flex-wrap items-center gap-3">
    <div class="flex flex-col">@foreach (['up' => '▲', 'down' => '▼'] as $d => $sym)<form method="post" action="{{ route('admin.categories.move', $c) }}">@csrf<input type="hidden" name="dir" value="{{ $d }}"><button class="w-9 h-7 rounded hover:bg-soft text-[13px]" aria-label="{{ $c->name }} {{ $d }}">{{ $sym }}</button></form>@endforeach</div>
    <div class="flex-1"><p class="font-display font-bold text-[19px]">{{ $c->name }}</p><p class="text-[13.5px] text-muted font-mono">/{{ $c->slug }} · {{ bn($c->posts_count) }} {{ t('খবর','posts') }}</p></div></div>
    @if ($c->children->isNotEmpty())<div class="flex flex-wrap gap-2 mt-3 pl-12">@foreach ($c->children as $s)<span class="inline-flex items-center h-9 px-3 rounded-md bg-soft text-[14.5px] font-semibold">{{ $s->name }}</span>@endforeach</div>@endif
  </li>@endforeach</ul>
@endsection
