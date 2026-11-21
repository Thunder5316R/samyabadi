<?php

namespace Tests\Feature;

use App\Models\SecurityLog;
use App\Models\User;
use App\Support\TrustedDevices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAuthTest extends TestCase
{
    use RefreshDatabase;

    private function passwordStep(User $u, string $pw = 'correct-horse-battery-1')
    {
        return $this->post('/admin/login', ['email' => $u->email, 'password' => $pw]);
    }

    public function test_login_page_renders_noindex_and_secure_headers(): void
    {
        $this->get('/admin/login')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_guests_cannot_reach_the_dashboard(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_wrong_password_gives_generic_error_and_is_logged(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->passwordStep($u, 'wrong-password')->assertSessionHasErrors(['email' => 'ই-মেইল বা পাসওয়ার্ড সঠিক নয়।']);
        $this->post('/admin/login', ['email' => 'nobody@example.com', 'password' => 'x'])->assertSessionHasErrors(['email' => 'ই-মেইল বা পাসওয়ার্ড সঠিক নয়।']);
        $this->assertSame(2, SecurityLog::where('event', 'auth.failed')->count());
        $this->assertGuest();
    }

    public function test_account_locks_after_five_failures(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        foreach (range(1, 5) as $_) {
            $this->passwordStep($u, 'nope');
        }
        $this->passwordStep($u)->assertSessionHasErrors('email');   // even the right password is refused now
        $this->assertTrue(SecurityLog::where('event', 'auth.locked')->exists());
        $this->assertGuest();
    }

    public function test_password_alone_does_not_log_in(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->passwordStep($u)->assertRedirect('/admin/2fa');
        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_valid_code_completes_login(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['code' => $this->otp()])->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->get('/admin')->assertOk();
        $this->assertTrue(SecurityLog::where('event', 'auth.login')->where('user_id', $u->id)->exists());
    }

    public function test_wrong_code_is_rejected(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_a_code_cannot_be_used_twice(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $code = $this->otp();
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['code' => $code])->assertRedirect('/admin');
        $this->post('/admin/logout');
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_recovery_code_works_exactly_once(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $codes = app(\App\Support\TwoFactor::class)->issueRecoveryCodes($u);
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['recovery_code' => $codes[0]])->assertRedirect('/admin');
        $this->post('/admin/logout');
        $this->passwordStep($u);
        $this->post('/admin/2fa', ['recovery_code' => $codes[0]])->assertSessionHasErrors('code');
        $this->assertCount(7, $u->fresh()->two_factor_recovery_codes);
    }

    public function test_trusted_device_skips_the_code_and_revoking_it_brings_it_back(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->passwordStep($u);
        $res = $this->post('/admin/2fa', ['code' => $this->otp(), 'trust_device' => '1']);
        $cookie = $res->getCookie(TrustedDevices::COOKIE);
        $this->assertNotNull($cookie);
        $this->assertTrue($cookie->isHttpOnly());
        $this->assertSame(1, $u->trustedDevices()->count());
        $this->post('/admin/logout');

        $this->withCookie(TrustedDevices::COOKIE, $cookie->getValue())->post('/admin/login', ['email' => $u->email, 'password' => 'correct-horse-battery-1'])
            ->assertRedirect('/admin');
        $this->assertAuthenticatedAs($u);
        $this->post('/admin/logout');

        $u->trustedDevices()->delete();
        $this->withCookie(TrustedDevices::COOKIE, $cookie->getValue())->post('/admin/login', ['email' => $u->email, 'password' => 'correct-horse-battery-1'])
            ->assertRedirect('/admin/2fa');
    }

    public function test_stolen_cookie_for_another_user_is_useless(): void
    {
        $a = User::factory()->withTwoFactor()->create();
        $b = User::factory()->withTwoFactor()->create();
        $this->passwordStep($a);
        $cookie = $this->post('/admin/2fa', ['code' => $this->otp(), 'trust_device' => '1'])->getCookie(TrustedDevices::COOKIE);
        $this->post('/admin/logout');
        $this->withCookie(TrustedDevices::COOKIE, $cookie->getValue())->post('/admin/login', ['email' => $b->email, 'password' => 'correct-horse-battery-1'])
            ->assertRedirect('/admin/2fa');
    }

    public function test_new_user_must_set_up_2fa_and_receives_recovery_codes(): void
    {
        $u = User::factory()->create(); // no 2FA yet
        $this->passwordStep($u)->assertRedirect('/admin/2fa/setup');
        $this->get('/admin/2fa/setup')->assertOk()->assertSee('<svg', false);
        $secret = session('login.setup_secret');
        $g = new \PragmaRX\Google2FA\Google2FA;
        $this->post('/admin/2fa/setup', ['code' => $g->getCurrentOtp($secret)])
            ->assertRedirect('/admin/security')->assertSessionHas('recovery_codes');
        $this->assertTrue($u->fresh()->hasTwoFactor());
        $this->assertAuthenticatedAs($u);
    }

    public function test_inactive_user_cannot_log_in_and_is_kicked_out_mid_session(): void
    {
        $u = User::factory()->withTwoFactor()->create(['is_active' => false]);
        $this->passwordStep($u)->assertSessionHasErrors('email');

        $v = $this->admin('editor');
        $v->forceFill(['is_active' => false])->save();
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_idle_session_is_logged_out(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->actingAs($u)->withSession(['auth.2fa_passed' => true, 'auth.last_seen' => time() - 3 * 3600])
            ->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_pending_2fa_step_expires(): void
    {
        $u = User::factory()->withTwoFactor()->create();
        $this->withSession(['login.pending_id' => $u->id, 'login.pending_at' => time() - 600])
            ->post('/admin/2fa', ['code' => $this->otp()])->assertRedirect('/admin/login');
        $this->assertGuest();
    }

    public function test_password_change_revokes_trusted_devices(): void
    {
        $u = $this->admin('reporter');
        $u->trustedDevices()->create(['token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDay()]);
        $this->put('/admin/security/password', ['current_password' => 'correct-horse-battery-1', 'password' => 'new-password-2026x', 'password_confirmation' => 'new-password-2026x'])
            ->assertSessionHasNoErrors();
        $this->assertSame(0, $u->trustedDevices()->count());
    }
}
