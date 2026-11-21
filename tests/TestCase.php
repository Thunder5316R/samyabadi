<?php

namespace Tests;

use App\Models\User;
use Database\Factories\UserFactory;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PragmaRX\Google2FA\Google2FA;

abstract class TestCase extends BaseTestCase
{
    protected function otp(int $offsetSteps = 0): string
    {
        $g = new Google2FA;

        return $g->oathTotp(UserFactory::$secret, $g->getTimestamp() + $offsetSteps);
    }

    /** Signs in exactly like a staff member who passed 2FA. */
    protected function admin(string $role = 'admin', array $attrs = []): User
    {
        $u = User::factory()->role($role)->withTwoFactor()->create($attrs);
        $this->actingAs($u)->withSession(['auth.2fa_passed' => true, 'auth.last_seen' => time()]);

        return $u;
    }
}
