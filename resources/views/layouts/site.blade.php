@php($nav = \App\Models\Category::top()->get())
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'সাম্যবাদী | গাহি সাম্যের গান')</title>
<x-favicons />
<meta name="description" content="@yield('description', 'সাম্যবাদী: দেশ ও বিশ্বের সর্বশেষ খবর, বিশ্লেষণ ও মতামত।')">
<meta name="theme-color" content="#0a0a0a">
<meta property="og:site_name" content="সাম্যবাদী">
<meta property="og:title" content="@yield('title', 'সাম্যবাদী')">
<meta property="og:type" content="@yield('ogtype', 'website')">
@stack('head')
<link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}">
</head>
<body class="pb-[64px] lg:pb-0">
<a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-[100] focus:bg-white focus:px-3 focus:py-2">মূল খবরে যান</a>
<header>
  <div class="bg-[#161616] text-[#b9b9b9] text-[13px] hidden md:block">
    <div class="wrap flex items-center justify-between gap-4 h-9">
      <p data-dateline>{{ \App\Support\Bn::dateLine(now()) }}</p>
      <div class="flex items-center gap-5"><a class="hover:text-white" href="{{ route('epaper') }}">ই-পেপার</a><a class="hover:text-white" href="{{ route('location') }}">আমার এলাকা</a></div>
    </div>
  </div>
  <div class="bg-bar text-white">
    <div class="wrap flex items-center gap-4 lg:gap-6 h-[64px] md:h-[78px]">
      <a href="{{ route('home') }}" class="shrink-0" aria-label="সাম্যবাদী প্রচ্ছদ"><img src="{{ asset('assets/img/logo.png') }}" alt="সাম্যবাদী SAMYABADI" class="h-[46px] md:h-[58px] w-auto"></a>
      <div class="hidden lg:flex items-center gap-4"><span class="block w-px h-9 bg-[#5a5a5a] rotate-[20deg]" aria-hidden="true"></span><span class="font-display font-bold text-[19px] leading-none text-white">গাহি <span class="text-brand">সাম্যের</span> গান</span></div>
      <button type="button" data-search-open class="hidden md:flex ml-auto items-center gap-2.5 h-11 w-full max-w-[380px] rounded-md bg-[#232323] px-4 text-[15px] text-[#a9a9a9] hover:bg-[#2c2c2c]"><x-icon name="search" />খবর, জায়গা বা বিষয় খুঁজুন</button>
      <div class="ml-auto md:ml-0 flex items-center gap-1">
        <a href="{{ route('latest') }}" class="hidden sm:inline-flex items-center gap-2 h-11 px-3 text-[15px] font-semibold"><span class="w-2 h-2 rounded-full bg-brand"></span>সর্বশেষ</a>
        <button type="button" data-search-open class="md:hidden inline-flex items-center justify-center w-11 h-11" aria-label="খুঁজুন"><x-icon name="search" class="w-6 h-6" /></button>
      </div>
    </div>
  </div>
  <p class="md:hidden bg-[#161616] text-[#b9b9b9] text-[12.5px] px-4 py-1.5 leading-snug" data-dateline>{{ \App\Support\Bn::dateLine(now()) }}</p>
</header>
<nav class="sticky top-0 z-30 bg-white border-b border-line" aria-label="বিভাগ">
  <div class="wrap flex items-stretch">
    <ul class="flex flex-1 overflow-x-auto noscroll -ml-3">
      <li class="shrink-0"><a href="{{ route('home') }}" class="block px-3 py-3.5 text-[16px] font-semibold border-b-[3px] {{ request()->routeIs('home') ? 'border-brand text-ink' : 'border-transparent text-ink2 hover:text-ink' }}">প্রচ্ছদ</a></li>
      @foreach ($nav as $c)
      <li class="shrink-0"><a href="{{ route('section', $c) }}" class="block px-3 py-3.5 text-[16px] font-semibold border-b-[3px] {{ (isset($activeSection) && $activeSection === $c->id) ? 'border-brand text-ink' : 'border-transparent text-ink2 hover:text-ink' }}">{{ $c->name }}</a></li>
      @endforeach
    </ul>
    <button type="button" data-drawer-open aria-controls="drawer" aria-expanded="false" class="hidden lg:inline-flex items-center gap-2 pl-4 ml-2 border-l border-line text-[15px] font-semibold shrink-0"><x-icon name="menu" class="w-[18px] h-[18px]" />সব বিভাগ</button>
  </div>
</nav>
@yield('ticker')
<main id="main">@yield('main')</main>
<footer class="bg-bar text-[#c9c9c9] mt-12">
  <div class="wrap py-10">
    <div class="grid gap-8 md:grid-cols-[1.4fr_1fr_1.3fr]">
      <div><img src="{{ asset('assets/img/logo.png') }}" alt="সাম্যবাদী" class="h-16 w-auto"><p class="font-display font-bold text-white text-[20px] mt-3">গাহি <span class="text-brand">সাম্যের</span> গান</p><p class="text-[15px] mt-3 leading-relaxed">দেশ ও বিশ্বের খবর, নিরপেক্ষ ও দায়িত্বশীলভাবে।</p></div>
      <div><h3 class="font-display font-bold text-white text-[17px] mb-3">বিভাগ</h3><ul class="grid grid-cols-2 gap-x-4 text-[15px]">@foreach ($nav as $c)<li><a class="inline-block py-1.5 hover:text-white" href="{{ route('section', $c) }}">{{ $c->name }}</a></li>@endforeach</ul></div>
      <div class="text-[15px] leading-relaxed"><h3 class="font-display font-bold text-white text-[17px] mb-3">সম্পাদকীয় তথ্য</h3>
        @php($S = fn ($k) => \App\Models\Setting::get($k))
        @if ($S('editor'))<p>সম্পাদক: <span class="text-white">{{ $S('editor') }}</span></p>@endif
        @if ($S('publisher'))<p class="mt-1">প্রকাশক: <span class="text-white">{{ $S('publisher') }}</span></p>@endif
        @if ($S('address'))<p class="mt-1">কার্যালয়: <span class="text-white">{{ $S('address') }}</span></p>@endif
        @if ($S('phone'))<p class="mt-1">ফোন: <span class="text-white">{{ $S('phone') }}</span></p>@endif
        @if ($S('email'))<p class="mt-1">ই-মেইল: <a class="text-white" href="mailto:{{ $S('email') }}">{{ $S('email') }}</a></p>@endif
        @if ($S('facebook_url'))<a href="{{ $S('facebook_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-4 h-11 px-4 rounded-md bg-[#1f1f1f] text-white"><x-icon name="fb" /> ফেসবুকে সাম্যবাদী</a>@endif
      </div>
    </div>
    <div class="border-t border-[#2a2a2a] mt-8 pt-5 flex flex-wrap justify-between gap-3 text-[13.5px] text-[#8f8f8f]"><p>© {{ bn(now()->year) }} সাম্যবাদী। সর্বস্বত্ব সংরক্ষিত।</p></div>
  </div>
</footer>
<nav class="lg:hidden fixed inset-x-0 bottom-0 z-40 bg-white border-t border-line grid grid-cols-4 pb-[env(safe-area-inset-bottom)]" aria-label="দ্রুত যাওয়া">
  <a href="{{ route('home') }}" class="flex flex-col items-center justify-center gap-0.5 min-h-[58px] text-[12.5px] font-semibold text-ink2"><x-icon name="home" class="w-[22px] h-[22px]" />প্রচ্ছদ</a>
  <a href="{{ route('latest') }}" class="flex flex-col items-center justify-center gap-0.5 min-h-[58px] text-[12.5px] font-semibold text-ink2"><x-icon name="clock" class="w-[22px] h-[22px]" />সর্বশেষ</a>
  <button type="button" data-drawer-open aria-controls="drawer" aria-expanded="false" class="flex flex-col items-center justify-center gap-0.5 min-h-[58px] text-[12.5px] font-semibold text-ink2"><x-icon name="menu" class="w-[22px] h-[22px]" />বিভাগ</button>
  <button type="button" data-search-open class="flex flex-col items-center justify-center gap-0.5 min-h-[58px] text-[12.5px] font-semibold text-ink2"><x-icon name="search" class="w-[22px] h-[22px]" />খুঁজুন</button>
</nav>
<div id="drawer" class="hidden fixed inset-0 z-[70] bg-black/50" aria-hidden="true">
  <div class="absolute inset-x-0 bottom-0 lg:bottom-auto lg:top-0 lg:left-auto lg:w-[420px] lg:h-full max-h-[85vh] lg:max-h-none overflow-auto bg-white rounded-t-2xl lg:rounded-none p-5" role="dialog" aria-label="সব বিভাগ">
    <div class="flex items-center justify-between mb-3"><h2 class="font-display font-bold text-[22px]">সব বিভাগ</h2><button type="button" data-drawer-close class="w-11 h-11 inline-flex items-center justify-center" aria-label="বন্ধ করুন"><x-icon name="close" class="w-6 h-6" /></button></div>
    <ul class="grid grid-cols-2 gap-2"><li><a href="{{ route('latest') }}" class="block p-3.5 rounded-md border border-line font-semibold">সর্বশেষ</a></li>@foreach ($nav as $c)<li><a href="{{ route('section', $c) }}" class="block p-3.5 rounded-md border border-line font-semibold">{{ $c->name }}</a></li>@endforeach</ul>
    <a href="{{ route('location') }}" class="mt-3 flex items-center gap-2 p-3.5 rounded-md bg-soft font-semibold"><x-icon name="pin" /> আমার এলাকার খবর</a>
    <a href="{{ route('epaper') }}" class="mt-2 flex items-center gap-2 p-3.5 rounded-md bg-soft font-semibold"><x-icon name="paper" /> ই-পেপার</a>
  </div>
</div>
<dialog id="search" class="w-full max-w-[680px] mt-0 sm:mt-[72px] mx-auto bg-white sm:rounded-xl h-full sm:h-auto overflow-auto p-4 sm:p-6" aria-label="খবর খুঁজুন">
  <form class="flex items-center gap-2 border-2 border-ink rounded-md pl-3" role="search" action="{{ route('search') }}">
    <x-icon name="search" class="w-5 h-5 text-muted" /><label class="sr-only" for="q">খুঁজুন</label>
    <input id="q" name="q" type="search" autocomplete="off" maxlength="80" placeholder="খবর, জায়গা বা বিষয় লিখুন" class="flex-1 min-h-[50px] bg-transparent outline-none text-[18px]">
    <button class="h-11 px-3 text-[15px] font-semibold bg-ink text-white rounded-r">খুঁজুন</button>
  </form>
  <div class="flex flex-wrap items-center gap-2 mt-3 text-[14px] text-muted">জনপ্রিয়: @foreach (['বন্যা','নোয়াখালী','ক্রিকেট','নির্বাচন'] as $q)<button type="button" data-q="{{ $q }}" class="h-9 px-3 rounded-md border border-line text-ink font-semibold">{{ $q }}</button>@endforeach</div>
  <button type="button" data-close class="mt-4 text-[15px] font-semibold text-ink2 min-h-[44px]">বন্ধ করুন</button>
  <p id="results-count" class="hidden"></p><ul id="results"></ul>
</dialog>
<script src="{{ asset('assets/app.js') }}?v={{ filemtime(public_path('assets/app.js')) }}" defer></script>
</body>
</html>
