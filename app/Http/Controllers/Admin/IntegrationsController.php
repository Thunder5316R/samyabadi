<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdSlot;
use App\Models\SecurityLog;
use App\Models\Setting;
use App\Models\User;
use App\Models\Webhook;
use App\Services\Webhooks;
use App\Support\ImageStore;
use App\Support\SafeUrl;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Admin-only: ads, site settings, API tokens and webhooks. */
class IntegrationsController extends Controller
{
    public const ABILITIES = ['posts:create-draft', 'posts:read', 'taxonomy:read'];

    /* ---------- Ads ---------- */
    public function ads()
    {
        foreach (AdSlot::DEFAULTS as $key => [$name, $size]) {
            AdSlot::firstOrCreate(['key' => $key], ['name' => $name, 'size' => $size]);
        }

        return view('admin.ads', ['slots' => AdSlot::orderBy('id')->get()]);
    }

    public function updateAd(Request $request, AdSlot $slot)
    {
        $data = $request->validate([
            'type' => 'required|in:image,adsense',
            'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'link_url' => 'nullable|url:https|max:500',
            'adsense_client' => ['nullable', 'regex:/^ca-pub-\d{10,20}$/'],
            'adsense_slot' => ['nullable', 'regex:/^\d{5,20}$/'],
            'is_active' => 'boolean',
            'starts_at' => 'nullable|date',
            'ends_at' => 'nullable|date|after:starts_at',
        ]);
        if ($request->hasFile('image')) {
            $slot->image_path = ImageStore::store($request->file('image'), 'ads');
        }
        $slot->fill(collect($data)->except('image')->all());
        $slot->is_active = $request->boolean('is_active');
        $slot->save();
        SecurityLog::record('settings.ad_updated', $request->user(), ['slot' => $slot->key, 'type' => $slot->type, 'active' => $slot->is_active]);

        return back()->with('ok', 'বিজ্ঞাপন হালনাগাদ হয়েছে।');
    }

    /* ---------- Settings ---------- */
    public function settings()
    {
        return view('admin.settings', [
            'fbTokenSet' => Setting::has('facebook_page_token'),
        ]);
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'editor' => 'nullable|string|max:120', 'publisher' => 'nullable|string|max:120', 'address' => 'nullable|string|max:255',
            'phone' => 'nullable|string|max:40', 'email' => 'nullable|email|max:190', 'facebook_url' => 'nullable|url:https|max:255',
            'facebook_page_id' => 'nullable|regex:/^\d{5,25}$/', 'facebook_page_token' => 'nullable|string|max:600',
            'facebook_graph_version' => ['nullable', 'regex:/^v\d{1,2}\.\d$/'], 'facebook_autopost' => 'boolean',
        ]);
        foreach (['editor', 'publisher', 'address', 'phone', 'email', 'facebook_url', 'facebook_page_id', 'facebook_graph_version'] as $k) {
            Setting::put($k, $data[$k] ?? null);
        }
        Setting::put('facebook_autopost', $request->boolean('facebook_autopost') ? '1' : '0');
        if ($request->filled('facebook_page_token')) { // empty field keeps the stored token
            Setting::put('facebook_page_token', $data['facebook_page_token']);
            SecurityLog::record('settings.facebook_token_changed', $request->user(), [], 'warn');
        }
        SecurityLog::record('settings.updated', $request->user());

        return back()->with('ok', 'সেটিংস সংরক্ষিত হয়েছে।');
    }

    /* ---------- API tokens & webhooks ---------- */
    public function api()
    {
        return view('admin.api', [
            'tokens' => \Laravel\Sanctum\PersonalAccessToken::with('tokenable')->latest()->get(),
            'users' => User::where('is_active', true)->orderBy('name')->get(),
            'hooks' => Webhook::latest()->get(),
        ]);
    }

    public function storeToken(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'user_id' => 'required|exists:users,id',
            'abilities' => 'required|array|min:1',
            'abilities.*' => Rule::in(self::ABILITIES),
            'days' => 'required|integer|in:30,90,365',
        ]);
        $user = User::findOrFail($data['user_id']);
        $token = $user->createToken($data['name'], $data['abilities'], now()->addDays((int) $data['days']));
        SecurityLog::record('api.token_created', $request->user(), ['for' => $user->id, 'abilities' => $data['abilities']], 'warn');

        return back()->with('new_token', $token->plainTextToken);
    }

    public function revokeToken(Request $request, int $id)
    {
        \Laravel\Sanctum\PersonalAccessToken::whereKey($id)->delete();
        SecurityLog::record('api.token_revoked', $request->user(), ['token_id' => $id]);

        return back()->with('ok', 'টোকেন বাতিল হয়েছে।');
    }

    public function storeWebhook(Request $request)
    {
        $data = $request->validate(['url' => 'required|url:https|max:500', 'events' => 'required|array|min:1', 'events.*' => Rule::in(Webhook::EVENTS)]);
        if (! SafeUrl::check($data['url'])) {
            throw ValidationException::withMessages(['url' => 'এই ঠিকানায় পাঠানো নিরাপদ নয় (https ও পাবলিক ঠিকানা লাগবে)।']);
        }
        $secret = Str::random(48);
        Webhook::create(['url' => $data['url'], 'events' => $data['events'], 'secret' => $secret]);
        SecurityLog::record('api.webhook_created', $request->user(), ['url' => $data['url']], 'warn');

        return back()->with('new_secret', $secret);
    }

    public function testWebhook(Webhook $webhook, Webhooks $hooks)
    {
        $status = $hooks->deliver($webhook, 'test', ['message' => 'Samyabadi test event']);

        return back()->with('ok', 'পরীক্ষা পাঠানো হয়েছে: '.($status ?: 'ব্যর্থ'));
    }

    public function deleteWebhook(Request $request, Webhook $webhook)
    {
        $webhook->delete();
        SecurityLog::record('api.webhook_deleted', $request->user(), ['id' => $webhook->id]);

        return back()->with('ok', 'ওয়েবহুক মুছে ফেলা হয়েছে।');
    }
}
