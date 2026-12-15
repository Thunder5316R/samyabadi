<!DOCTYPE html>
<html lang="bn"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex, nofollow">
<title>@yield('title') · সাম্যবাদী নিউজরুম</title>
<x-favicons /><link rel="stylesheet" href="{{ asset('assets/app.css') }}?v={{ filemtime(public_path('assets/app.css')) }}"></head>
<body class="min-h-screen bg-bar text-ink flex flex-col">
<main class="flex-1 flex items-start sm:items-center justify-center px-4 py-10">
  <div class="w-full max-w-[420px]">
    <img src="{{ asset('assets/img/logo.png') }}" alt="সাম্যবাদী" class="h-16 w-auto mx-auto">
    <p class="text-center text-[#9a9a9a] text-[14px] mt-2">নিউজরুম · শুধু অনুমোদিত কর্মীদের জন্য</p>
    <div class="bg-white rounded-xl p-6 sm:p-8 mt-6">
      @if (session('status'))<p class="mb-4 text-[14.5px] bg-soft rounded-md p-3" role="status">{{ session('status') }}</p>@endif
      @yield('main')
    </div>
    <p class="text-center text-[#8a8a8a] text-[13px] mt-5">সব লগইন চেষ্টা নিরাপত্তা লগে রেকর্ড হয়। ৫ বার ভুল হলে ১৫ মিনিট অপেক্ষা করতে হবে।</p>
  </div>
</main>
<script src="{{ asset('assets/app.js') }}" defer></script>
</body></html>
