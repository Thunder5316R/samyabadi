<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/** TOTP 2FA with replay protection and single-use, hashed recovery codes. */
class TwoFactor
{
    public function __construct(private Google2FA $g = new Google2FA) {}

    public function newSecret(): string
    {
        return $this->g->generateSecretKey(32);
    }

    public function qrSvg(User $user, string $secret): string
    {
        $uri = $this->g->getQRCodeUrl(config('app.name', 'Samyabadi'), $user->email, $secret);

        return (new Writer(new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd)))->writeString($uri);
    }

    /** Checks a code against a secret; used during setup before the secret is saved. */
    public function check(string $secret, string $code): bool
    {
        return (bool) $this->g->verifyKey($secret, $this->clean($code), 1);
    }

    /** Verifies and records the time-step so the same code can never be used twice. */
    public function verify(User $user, string $code): bool
    {
        if (! $user->two_factor_secret) {
            return false;
        }
        $step = $this->g->verifyKeyNewer($user->two_factor_secret, $this->clean($code), $user->two_factor_last_step, 1);
        if ($step === false) {
            return false;
        }
        $user->forceFill(['two_factor_last_step' => $step === true ? $this->g->getTimestamp() : $step])->save();

        return true;
    }

    /** Returns the plain codes once; only their hashes are stored. */
    public function issueRecoveryCodes(User $user): array
    {
        $plain = collect(range(1, 8))->map(fn () => Str::lower(Str::random(4).'-'.Str::random(4)))->all();
        $user->forceFill(['two_factor_recovery_codes' => array_map(fn ($c) => Hash::make($c), $plain)])->save();

        return $plain;
    }

    public function useRecoveryCode(User $user, string $code): bool
    {
        $code = Str::lower(trim($code));
        $codes = $user->two_factor_recovery_codes ?? [];
        foreach ($codes as $i => $hash) {
            if (Hash::check($code, $hash)) {
                unset($codes[$i]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                return true;
            }
        }

        return false;
    }

    public function enable(User $user, string $secret): void
    {
        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => null])->save();
    }

    private function clean(string $code): string
    {
        return preg_replace('/\D/', '', $code) ?? '';
    }
}
