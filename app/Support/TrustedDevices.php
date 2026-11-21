<?php

namespace App\Support;

use App\Models\TrustedDevice;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/** "Trust this device for 30 days": random token in an encrypted, HTTP-only cookie; only its SHA-256 is stored. */
class TrustedDevices
{
    public const COOKIE = 'sam_td';
    public const DAYS = 30;

    public function issue(User $user, Request $request): void
    {
        $token = Str::random(64);
        TrustedDevice::create([
            'user_id' => $user->id,
            'token_hash' => hash('sha256', $token),
            'name' => $this->deviceName($request->userAgent()),
            'ip' => $request->ip(),
            'expires_at' => now()->addDays(self::DAYS),
        ]);
        Cookie::queue(Cookie::make(self::COOKIE, $user->id.'|'.$token, self::DAYS * 24 * 60, '/admin', null, null, true, false, 'strict'));
    }

    public function isTrusted(User $user, Request $request): bool
    {
        $raw = (string) $request->cookie(self::COOKIE);
        [$uid, $token] = array_pad(explode('|', $raw, 2), 2, '');
        if ((int) $uid !== $user->id || strlen($token) !== 64) {
            return false;
        }
        $device = TrustedDevice::where('user_id', $user->id)->where('token_hash', hash('sha256', $token))->where('expires_at', '>', now())->first();
        $device?->forceFill(['last_used_at' => now()])->save();

        return (bool) $device;
    }

    public function revokeAll(User $user): void
    {
        $user->trustedDevices()->delete();
    }

    private function deviceName(?string $ua): string
    {
        $ua = (string) $ua;
        $os = str_contains($ua, 'iPhone') ? 'আইফোন' : (str_contains($ua, 'Android') ? 'অ্যান্ড্রয়েড' : (str_contains($ua, 'Mac') ? 'ম্যাক' : (str_contains($ua, 'Windows') ? 'উইন্ডোজ' : 'ডিভাইস')));
        $br = str_contains($ua, 'Edg') ? 'এজ' : (str_contains($ua, 'Chrome') ? 'ক্রোম' : (str_contains($ua, 'Firefox') ? 'ফায়ারফক্স' : (str_contains($ua, 'Safari') ? 'সাফারি' : 'ব্রাউজার')));

        return "$os · $br";
    }
}
