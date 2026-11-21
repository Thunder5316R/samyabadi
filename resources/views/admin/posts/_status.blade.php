@php($cls = ['draft' => 'bg-[#ececec] text-ink2', 'review' => 'bg-[#fff3d6] text-[#7a5200]', 'scheduled' => 'bg-[#e3edff] text-[#1c46b3]', 'published' => 'bg-[#e3f4e8] text-[#13663a]', 'returned' => 'bg-brand-tint text-brand-dark'][$s->value])
<span class="pill {{ $cls }}">{{ app()->getLocale() === 'en' ? ucfirst($s->value) : $s->label() }}</span>
