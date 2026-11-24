@extends('admin.layout')
@section('title', t('API ও ওয়েবহুক','API & webhooks'))
@section('main')
@if ($tok = session('new_token'))<div class="card p-4 mb-5 border-l-4 !border-l-brand" role="status"><p class="font-semibold">{{ t('নতুন টোকেন: এখনই কপি করুন, আর দেখানো হবে না।','New token: copy it now, it will not be shown again.') }}</p><code class="block mt-2 p-3 bg-soft rounded-md font-mono text-[13.5px] break-all">{{ $tok }}</code></div>@endif
@if ($sec = session('new_secret'))<div class="card p-4 mb-5 border-l-4 !border-l-brand" role="status"><p class="font-semibold">{{ t('ওয়েবহুকের গোপন চাবি (স্বাক্ষর যাচাইয়ের জন্য), একবারই দেখানো হচ্ছে:','Webhook signing secret, shown once:') }}</p><code class="block mt-2 p-3 bg-soft rounded-md font-mono text-[13.5px] break-all">{{ $sec }}</code></div>@endif
<p class="text-ink2 mb-5 max-w-[75ch]">{{ t('টোকেন দিয়ে শুধু খসড়া তৈরি ও পড়া যায়; প্রকাশ সবসময় সম্পাদকের হাতে। অনুরোধ পাঠাতে হেডার: Authorization: Bearer <টোকেন>। এন্ডপয়েন্ট: POST /api/v1/posts, GET /api/v1/categories, GET /api/v1/places, GET /api/v1/posts/{id}','Tokens can only create drafts and read; publishing stays with an editor. Header: Authorization: Bearer <token>. Endpoints: POST /api/v1/posts, GET /api/v1/categories, GET /api/v1/places, GET /api/v1/posts/{id}') }}</p>
<section class="card">
  <form method="post" action="{{ route('admin.api.tokens') }}" class="p-4 border-b border-line grid sm:grid-cols-2 lg:grid-cols-[1fr_1fr_auto_auto] gap-3 items-end">@csrf
    <label><span class="lbl">{{ t('নাম','Name') }}</span><input name="name" class="field" required maxlength="60" placeholder="n8n · সংবাদ সংগ্রহ"></label>
    <label><span class="lbl">{{ t('কার নামে (খসড়ার লেখক)','Acts as (draft author)') }}</span><select name="user_id" class="field">@foreach ($users as $u)<option value="{{ $u->id }}">{{ $u->name }} · {{ $u->role->label() }}</option>@endforeach</select></label>
    <label><span class="lbl">{{ t('মেয়াদ','Expires') }}</span><select name="days" class="field"><option value="30">৩০ দিন</option><option value="90" selected>৯০ দিন</option><option value="365">১ বছর</option></select></label>
    <button class="btn-dark">{{ t('টোকেন তৈরি','Create token') }}</button>
    <fieldset class="sm:col-span-2 lg:col-span-4 flex flex-wrap gap-4"><legend class="sr-only">Abilities</legend>@foreach (\App\Http\Controllers\Admin\IntegrationsController::ABILITIES as $a)<label class="flex items-center gap-2 font-mono text-[14px] min-h-[36px]"><input type="checkbox" name="abilities[]" value="{{ $a }}" @checked($a !== 'posts:read') class="w-5 h-5 accent-[#0d0d0d]">{{ $a }}</label>@endforeach</fieldset>
  </form>
  <div class="overflow-x-auto"><table class="tbl w-full min-w-[640px]"><thead><tr><th>{{ t('নাম','Name') }}</th><th>{{ t('অনুমতি','Abilities') }}</th><th>{{ t('শেষ ব্যবহার','Last used') }}</th><th>{{ t('মেয়াদ','Expires') }}</th><th></th></tr></thead>
  <tbody>@forelse ($tokens as $tk)<tr><td class="font-semibold">{{ $tk->name }}<span class="block text-[13px] text-muted font-normal">{{ $tk->tokenable?->name }}</span></td><td>@foreach ($tk->abilities as $a)<span class="pill bg-soft text-ink2 font-mono mr-1">{{ $a }}</span>@endforeach</td><td class="text-[14px] text-muted">{{ $tk->last_used_at ? \App\Support\Bn::ago($tk->last_used_at) : '—' }}</td><td class="text-[14px]">{{ $tk->expires_at ? \App\Support\Bn::date($tk->expires_at) : '—' }}</td>
    <td class="text-right"><form method="post" action="{{ route('admin.api.tokens.revoke', $tk->id) }}">@csrf @method('DELETE')<button class="text-brand font-semibold text-[14px] min-h-[38px]">{{ t('বাতিল','Revoke') }}</button></form></td></tr>@empty<tr><td colspan="5" class="text-muted py-6">{{ t('কোনো টোকেন নেই।','No tokens.') }}</td></tr>@endforelse</tbody></table></div>
</section>
<section class="card mt-6">
  <form method="post" action="{{ route('admin.api.webhooks') }}" class="p-4 border-b border-line grid gap-3">@csrf
    <h2 class="font-display font-bold text-[19px]">{{ t('ওয়েবহুক','Webhooks') }}</h2>
    <label><span class="lbl">URL (https)</span><input name="url" class="field font-mono" required placeholder="https://n8n.example.com/webhook/..."></label>
    <fieldset class="flex flex-wrap gap-4"><legend class="sr-only">Events</legend>@foreach (\App\Models\Webhook::EVENTS as $e)<label class="flex items-center gap-2 font-mono text-[14px] min-h-[36px]"><input type="checkbox" name="events[]" value="{{ $e }}" checked class="w-5 h-5 accent-[#0d0d0d]">{{ $e }}</label>@endforeach</fieldset>
    <button class="btn-dark justify-self-start">{{ t('যোগ করুন','Add') }}</button>
  </form>
  <ul>@forelse ($hooks as $h)<li class="px-5 py-4 border-b border-line last:border-0 flex flex-wrap items-center gap-3"><span class="font-mono text-[14px] flex-1 break-all">{{ $h->url }}<span class="block">@foreach ($h->events as $e)<span class="pill bg-soft text-ink2 mr-1">{{ $e }}</span>@endforeach</span></span>
    <span class="pill {{ $h->last_status >= 200 && $h->last_status < 300 ? 'bg-[#e3f4e8] text-[#13663a]' : 'bg-soft text-ink2' }}">{{ $h->last_status ?? '—' }}</span>
    <form method="post" action="{{ route('admin.api.webhooks.test', $h) }}">@csrf<button class="font-semibold text-[14px] min-h-[38px]">{{ t('পরীক্ষা','Test') }}</button></form>
    <form method="post" action="{{ route('admin.api.webhooks.delete', $h) }}">@csrf @method('DELETE')<button class="text-brand font-semibold text-[14px] min-h-[38px]">{{ t('মুছুন','Delete') }}</button></form></li>@empty<li class="px-5 py-6 text-muted">{{ t('কোনো ওয়েবহুক নেই।','No webhooks.') }}</li>@endforelse</ul>
  <p class="px-5 py-3 text-[13px] text-muted border-t border-line">{{ t('যাচাই: X-Samyabadi-Signature = "sha256=" + HMAC-SHA256(secret, X-Samyabadi-Timestamp + "." + body)','Verify: X-Samyabadi-Signature = "sha256=" + HMAC-SHA256(secret, X-Samyabadi-Timestamp + "." + body)') }}</p>
</section>
@endsection
