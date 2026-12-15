@php($tabs = [['admin.ai-news.dashboard', t('ড্যাশবোর্ড','Dashboard')], ['admin.ai-news.sources', t('উৎস','Sources')], ['admin.ai-news.testing', t('পরীক্ষাগার','Testing lab')], ['admin.ai-news.discovered', t('সংগৃহীত খবর','Discovered')], ['admin.ai-news.generated', t('এআই প্রতিবেদন','AI reports')], ['admin.ai-news.archive', t('সংরক্ষণাগার','Archive')]])
<nav class="flex flex-wrap gap-2 mb-6" aria-label="AI News">
  @foreach ($tabs as [$r, $label])@php($on = request()->routeIs($r) || ($r === 'admin.ai-news.discovered' && request()->routeIs('admin.ai-news.item')) || ($r === 'admin.ai-news.generated' && request()->routeIs('admin.ai-news.report')))
  <a href="{{ route($r) }}" class="{{ $on ? 'btn-dark' : 'btn-line' }} !min-h-[40px] !text-[14px]" @if($on) aria-current="page" @endif>{{ $label }}</a>
  @endforeach
</nav>
