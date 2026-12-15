@php($u = auth()->user())
@php($reviewCount = $u->canEdit() ? \App\Models\Post::where('status', 'review')->count() : 0)
@php($nav = [
  [t('মূল','Main'), [['admin.dashboard', t('ড্যাশবোর্ড','Dashboard'), 0]]],
  [t('কনটেন্ট','Content'), array_values(array_filter([['admin.posts.index', t('সব খবর','All posts'), 0], ['admin.posts.create', t('নতুন খবর','New post'), 0], $u->canEdit() ? ['admin.review', t('পর্যালোচনা','Review'), $reviewCount] : null, $u->canEdit() ? ['admin.epaper', t('ই-পেপার','E-paper'), 0] : null]))],
  $u->isAdmin() ? [t('পরিচালনা','Manage'), [['admin.categories', t('বিভাগ ও উপবিভাগ','Sections'), 0], ['admin.users', t('প্রতিবেদক ও ব্যবহারকারী','Reporters & users'), 0], ['admin.ads', t('বিজ্ঞাপন','Ads'), 0], ['admin.ai-news.dashboard', t('এআই নিউজ','AI News'), 0], ['admin.settings', t('সেটিংস','Settings'), 0], ['admin.api', t('API ও ওয়েবহুক','API & webhooks'), 0], ['admin.log', t('নিরাপত্তা লগ','Security log'), 0]]] : null,
  [t('অ্যাকাউন্ট','Account'), [['admin.security', t('আমার নিরাপত্তা','My security'), 0]]],
])
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>@yield('title') · {{ t('সাম্যবাদী নিউজরুম','Samyabadi newsroom') }}</title>
<x-favicons />
<link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}"></head>
<body class="bg-soft text-[16px]">
<div id="sb-scrim" class="hidden fixed inset-0 bg-black/40 z-30 lg:hidden"></div>
<aside id="sidebar" class="fixed inset-y-0 left-0 z-40 w-[264px] bg-bar text-[#cfcfcf] flex flex-col -translate-x-full lg:translate-x-0 transition-transform">
  <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 h-[64px] px-4 border-b border-[#222]"><img src="{{ asset('assets/img/logo.png') }}" alt="সাম্যবাদী" class="h-10 w-auto"><span class="text-[12px] font-semibold text-[#8a8a8a]">{{ t('নিউজরুম','Newsroom') }}</span></a>
  <nav class="flex-1 overflow-y-auto py-3 text-[15px]">
    @foreach (array_filter($nav) as [$group, $items])
      <p class="px-5 pt-4 pb-1.5 text-[12px] font-semibold text-[#7c7c7c]">{{ $group }}</p>
      <ul>@foreach ($items as [$route, $label, $badge])@php($on = request()->routeIs($route) || ($route === 'admin.ai-news.dashboard' && request()->routeIs('admin.ai-news.*')))
        <li><a href="{{ route($route) }}" class="flex items-center justify-between gap-2 mx-2 px-3 py-2.5 rounded-md {{ $on ? 'bg-[#1f1f1f] text-white font-semibold shadow-[inset_3px_0_0_#cf030b]' : 'hover:bg-[#171717] hover:text-white' }}" @if($on) aria-current="page" @endif>{{ $label }}@if($badge)<span class="pill bg-brand text-white">{{ bn($badge) }}</span>@endif</a></li>
      @endforeach</ul>
    @endforeach
  </nav>
  <div class="border-t border-[#222] p-4 text-[13.5px]"><p class="text-white font-semibold">{{ $u->name }}</p><p class="text-[#8a8a8a]">{{ $u->role->label() }}</p>
    <form method="post" action="{{ route('admin.logout') }}">@csrf<button class="mt-2 min-h-[40px] font-semibold text-brand">{{ t('লগআউট','Log out') }}</button></form></div>
</aside>
<div class="lg:pl-[264px] min-h-screen flex flex-col">
  <header class="sticky top-0 z-20 bg-white border-b border-line"><div class="flex items-center gap-3 h-[64px] px-4 sm:px-6">
    <button type="button" data-sidebar class="lg:hidden w-11 h-11 -ml-2 inline-flex items-center justify-center" aria-label="{{ t('মেনু','Menu') }}" aria-expanded="false"><svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7h16M4 12h16M4 17h16"/></svg></button>
    <h1 class="font-display font-bold text-[20px] sm:text-[22px] mr-auto truncate">@yield('title')</h1>
    <form method="post" action="{{ route('admin.locale') }}" class="flex rounded-md border border-line p-0.5 text-[13.5px] font-semibold">@csrf
      <button name="locale" value="bn" aria-pressed="{{ app()->getLocale() === 'bn' ? 'true' : 'false' }}" class="h-9 px-2.5 rounded aria-pressed:bg-ink aria-pressed:text-white">বাংলা</button>
      <button name="locale" value="en" aria-pressed="{{ app()->getLocale() === 'en' ? 'true' : 'false' }}" class="h-9 px-2.5 rounded aria-pressed:bg-ink aria-pressed:text-white">EN</button></form>
    <a href="{{ route('home') }}" class="hidden sm:inline-flex btn-line !min-h-[40px] !text-[14px]">{{ t('সাইট দেখুন','View site') }}</a>
    @yield('action')
  </div></header>
  <main class="flex-1 p-4 sm:p-6 lg:p-8">
    @if (session('ok'))<div class="card p-3.5 mb-5 border-l-4 !border-l-[#13663a] text-[15px]" role="status">{{ session('ok') }}</div>@endif
    @if (session('error'))<div class="card p-3.5 mb-5 border-l-4 !border-l-brand text-[15px]" role="alert">{{ session('error') }}</div>@endif
    @if ($errors->any())<div class="card p-3.5 mb-5 border-l-4 !border-l-brand text-[15px]" role="alert"><ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    @yield('main')
  </main>
</div>
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</body></html>
