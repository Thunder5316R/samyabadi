<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Post;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\TrustedDevices;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $today = now('Asia/Dhaka')->startOfDay()->utc();

        return view('admin.dashboard', [
            'publishedToday' => Post::where('status', PostStatus::Published)->where('published_at', '>=', $today)->count(),
            'inReview' => Post::where('status', PostStatus::Review)->count(),
            'scheduled' => Post::where('status', PostStatus::Scheduled)->count(),
            'reviewQueue' => Post::with(['author', 'category'])->where('status', PostStatus::Review)->oldest('updated_at')->limit(5)->get(),
            'mostRead' => Post::live()->where('published_at', '>=', now()->subDay())->orderByDesc('views')->limit(5)->get(),
            'aiDrafts' => $request->user()->canEdit() ? Post::with('category')->where('status', PostStatus::Draft)->where('review_note', 'like', 'এআই খসড়া%')->latest('id')->limit(12)->get() : collect(),
            'failed24h' => SecurityLog::whereIn('event', ['auth.failed', 'auth.2fa_failed'])->where('created_at', '>=', now()->subDay())->count(),
        ]);
    }

    /* ---------- Categories (admin) ---------- */
    public function categories()
    {
        return view('admin.categories', ['categories' => Category::top()->withCount('posts')->with('children')->get()]);
    }

    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'slug' => 'required|string|max:60|regex:/^[a-z0-9-]+$/|unique:categories,slug',
            'parent_id' => ['nullable', Rule::exists('categories', 'id')->whereNull('parent_id')],
        ]);
        $data['position'] = (int) Category::where('parent_id', $data['parent_id'] ?? null)->max('position') + 1;
        Category::create($data);
        SecurityLog::record('settings.category_created', $request->user(), ['slug' => $data['slug']]);

        return back()->with('ok', 'বিভাগ যোগ হয়েছে।');
    }

    public function moveCategory(Request $request, Category $category)
    {
        $dir = $request->validate(['dir' => 'required|in:up,down'])['dir'];
        $sibling = Category::where('parent_id', $category->parent_id)
            ->where('position', $dir === 'up' ? '<' : '>', $category->position)
            ->orderBy('position', $dir === 'up' ? 'desc' : 'asc')->first();
        if ($sibling) {
            [$category->position, $sibling->position] = [$sibling->position, $category->position];
            $category->save();
            $sibling->save();
        }

        return back();
    }

    /* ---------- Users (admin) ---------- */
    public function users()
    {
        return view('admin.users', ['users' => User::orderBy('role')->orderBy('name')->get()]);
    }

    /** Creates the account with a one-time password shown once; 2FA setup is forced at first sign-in. */
    public function storeUser(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:80',
            'email' => 'required|email|max:190|unique:users,email',
            'role' => ['required', Rule::enum(Role::class)],
            'default_byline' => 'nullable|string|max:120',
        ]);
        $temp = Str::password(16, symbols: false);
        $user = User::create($data + ['password' => $temp]);
        SecurityLog::record('user.created', $request->user(), ['user_id' => $user->id, 'role' => $data['role']]);

        return back()->with('temp_password', [$user->email, $temp]);
    }

    public function updateUser(Request $request, User $user)
    {
        $data = $request->validate(['role' => ['required', Rule::enum(Role::class)], 'is_active' => 'required|boolean']);
        if ($user->is($request->user()) && ($data['role'] !== 'admin' || ! $data['is_active'])) {
            return back()->withErrors(['role' => 'নিজের অ্যাডমিন অধিকার বা অ্যাকাউন্ট বন্ধ করা যায় না।']);
        }
        $before = $user->role->value;
        $user->forceFill(['role' => $data['role'], 'is_active' => $data['is_active']])->save();
        if (! $user->is_active) {
            app(TrustedDevices::class)->revokeAll($user);
        }
        SecurityLog::record('user.updated', $request->user(), ['user_id' => $user->id, 'role' => "$before → {$data['role']}", 'active' => $user->is_active]);

        return back()->with('ok', 'হালনাগাদ হয়েছে।');
    }

    public function resetUser2fa(Request $request, User $user)
    {
        $user->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null])->save();
        app(TrustedDevices::class)->revokeAll($user);
        SecurityLog::record('user.2fa_reset', $request->user(), ['user_id' => $user->id], 'warn');

        return back()->with('ok', 'পরের লগইনে নতুন করে ২এফএ সেটআপ করতে হবে।');
    }

    /* ---------- Security log (admin) ---------- */
    public function log(Request $request)
    {
        $logs = SecurityLog::with('user')
            ->when($request->query('severity') === 'warn', fn ($q) => $q->where('severity', 'warn'))
            ->latest('id')->paginate(50)->withQueryString();

        return view('admin.log', ['logs' => $logs]);
    }

    /* ---------- My security (everyone) ---------- */
    public function security(Request $request)
    {
        return view('admin.security', ['devices' => $request->user()->trustedDevices()->where('expires_at', '>', now())->latest()->get()]);
    }

    public function regenerateCodes(Request $request, TwoFactor $tfa)
    {
        $request->validate(['password' => 'required|current_password']);
        $codes = $tfa->issueRecoveryCodes($request->user());
        SecurityLog::record('auth.recovery_regenerated', $request->user());

        return back()->with('recovery_codes', $codes);
    }

    public function revokeDevice(Request $request, int $id)
    {
        $request->user()->trustedDevices()->whereKey($id)->delete();
        SecurityLog::record('auth.device_revoked', $request->user());

        return back()->with('ok', 'ডিভাইসটি বাতিল হয়েছে।');
    }

    public function changePassword(Request $request, TrustedDevices $devices)
    {
        $data = $request->validate([
            'current_password' => 'required|current_password',
            'password' => ['required', 'confirmed', Password::min(12)->letters()->numbers()],
        ]);
        $user = $request->user();
        $user->forceFill(['password' => Hash::make($data['password'])])->save();
        $devices->revokeAll($user);
        \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $user->id)->where('id', '!=', $request->session()->getId())->delete();
        SecurityLog::record('auth.password_changed', $user);

        return back()->with('ok', 'পাসওয়ার্ড বদলেছে। অন্য সব ডিভাইস থেকে লগআউট করা হয়েছে।');
    }

    public function setLocale(Request $request)
    {
        $request->user()->forceFill(['locale' => $request->validate(['locale' => 'required|in:bn,en'])['locale']])->save();

        return back();
    }
}
