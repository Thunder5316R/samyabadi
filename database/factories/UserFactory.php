<?php

namespace Database\Factories;

use App\Support\TwoFactor;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    public static string $secret = 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP';

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'correct-horse-battery-1',
            'role' => 'reporter',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function role(string $role): static { return $this->state(['role' => $role]); }

    /** User with 2FA already confirmed using a known test secret. */
    public function withTwoFactor(): static
    {
        return $this->afterCreating(fn ($u) => app(TwoFactor::class)->enable($u, self::$secret));
    }
}
