@php($c = ['pass' => 'bg-[#e3f4e8] text-[#13663a]', 'warn' => 'bg-[#fff4d6] text-[#7a5300]', 'fail' => 'bg-brand-tint text-brand'])
@php($l = ['pass' => t('ঠিক আছে','Pass'), 'warn' => t('সতর্কতা','Warning'), 'fail' => t('ব্যর্থ','Fail')])
@if ($s)<span class="pill {{ $c[$s] ?? 'bg-soft text-ink2' }}">{{ $l[$s] ?? $s }}</span>@else<span class="pill bg-soft text-muted">{{ t('পরীক্ষা হয়নি','Not tested') }}</span>@endif
