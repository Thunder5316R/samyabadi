<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\SecurityLog;
use App\Models\User;
use App\Support\TrustedDevices;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdminLoginController extends Controller
{
    private const PENDING_TTL = 300; // seconds to finish 2FA after the password step

    public function __construct(private TwoFactor $tfa, private TrustedDevices $devices) {}

    public function show(Request $request)
    {
        if (Auth::check() && $request->session()->get('auth.2fa_passed')) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email|max:190', 'password' => 'required|string|max:200']);
        $key = 'login:'.Str::lower($data['email']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, config('samyabadi.login_max_attempts'))) {
            SecurityLog::record('auth.locked', null, ['email' => $data['email']], 'warn');
            throw ValidationException::withMessages(['email' => 'অনেকবার ভুল চেষ্টা হয়েছে। '.ceil(RateLimiter::availableIn($key) / 60).' মিনিট পর আবার চেষ্টা করুন।']);
        }

        $user = User::where('email', $data['email'])->first();
        // Same message and roughly the same work whether or not the email exists.
        $ok = $user ? Hash::check($data['password'], $user->password) : Hash::check($data['password'], '$2y$12$'.str_repeat('a', 53));

        if (! $ok || ! $user->is_active) {
            RateLimiter::hit($key, config('samyabadi.login_decay_seconds'));
            SecurityLog::record('auth.failed', $user, ['email' => $data['email']], 'warn');
            throw ValidationException::withMessages(['email' => 'ই-মেইল বা পাসওয়ার্ড সঠিক নয়।']);
        }
        RateLimiter::clear($key);

        $request->session()->regenerate();
        $request->session()->put(['login.pending_id' => $user->id, 'login.pending_at' => time()]);

        if (! $user->hasTwoFactor()) {
            return redirect()->route('admin.2fa.setup');
        }
        if ($this->devices->isTrusted($user, $request)) {
            return $this->complete($request, $user, 'auth.login_trusted');
        }

        return redirect()->route('admin.2fa');
    }

    public function challenge(Request $request)
    {
        return $this->pending($request) ? view('admin.auth.challenge') : redirect()->route('admin.login');
    }

    public function verify(Request $request)
    {
        $user = $this->pending($request);
        if (! $user) {
            return redirect()->route('admin.login');
        }
        $request->validate(['code' => 'nullable|string|max:12', 'recovery_code' => 'nullable|string|max:20']);
        $key = '2fa:'.$user->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            SecurityLog::record('auth.2fa_locked', $user, [], 'warn');
            throw ValidationException::withMessages(['code' => 'অনেকবার ভুল কোড। ১৫ মিনিট পর আবার চেষ্টা করুন।']);
        }

        if ($request->filled('recovery_code')) {
            $ok = $this->tfa->useRecoveryCode($user, $request->input('recovery_code'));
            $event = 'auth.login_recovery_code';
        } else {
            $ok = $this->tfa->verify($user, (string) $request->input('code'));
            $event = 'auth.login';
        }

        if (! $ok) {
            RateLimiter::hit($key, 900);
            SecurityLog::record('auth.2fa_failed', $user, [], 'warn');
            throw ValidationException::withMessages(['code' => 'কোডটি সঠিক নয় বা আগে ব্যবহার হয়েছে।']);
        }
        RateLimiter::clear($key);
        if ($request->boolean('trust_device')) {
            $this->devices->issue($user, $request);
        }

        return $this->complete($request, $user, $event);
    }

    /** First login of an invited user: scan the QR, confirm one code, get recovery codes. */
    public function setup(Request $request)
    {
        $user = $this->pending($request);
        if (! $user || $user->hasTwoFactor()) {
            return redirect()->route('admin.login');
        }
        $secret = $request->session()->get('login.setup_secret') ?? $this->tfa->newSecret();
        $request->session()->put('login.setup_secret', $secret);

        return view('admin.auth.setup', ['qr' => $this->tfa->qrSvg($user, $secret), 'secret' => $secret]);
    }

    public function confirmSetup(Request $request)
    {
        $user = $this->pending($request);
        $secret = $request->session()->get('login.setup_secret');
        if (! $user || ! $secret || $user->hasTwoFactor()) {
            return redirect()->route('admin.login');
        }
        $request->validate(['code' => 'required|string|max:12']);
        if (! $this->tfa->check($secret, $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'কোডটি মেলেনি। অ্যাপে দেখানো নতুন কোড লিখুন।']);
        }
        $this->tfa->enable($user, $secret);
        $codes = $this->tfa->issueRecoveryCodes($user);
        SecurityLog::record('auth.2fa_enabled', $user);
        $request->session()->forget('login.setup_secret');
        $this->complete($request, $user, 'auth.login');

        return redirect()->route('admin.security')->with('recovery_codes', $codes);
    }

    public function logout(Request $request)
    {
        SecurityLog::record('auth.logout', $request->user());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login');
    }

    private function pending(Request $request): ?User
    {
        $id = $request->session()->get('login.pending_id');
        $at = (int) $request->session()->get('login.pending_at');
        if (! $id || time() - $at > self::PENDING_TTL) {
            return null;
        }

        return User::where('id', $id)->where('is_active', true)->first();
    }

    private function complete(Request $request, User $user, string $event)
    {
        $request->session()->forget(['login.pending_id', 'login.pending_at']);
        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put(['auth.2fa_passed' => true, 'auth.last_seen' => time()]);
        $user->forceFill(['last_login_at' => now()])->save();
        SecurityLog::record($event, $user);

        return redirect()->intended(route('admin.dashboard'));
    }
}
