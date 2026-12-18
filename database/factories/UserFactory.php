<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => Str::lower(fake()->unique()->userName()).'@test.lo5.local',
            'password' => static::$password ??= Hash::make('password-testowe-123'),
            'status' => User::STATUS_ACTIVE,
            'remember_token' => Str::random(10),
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(function (User $u) {
            if ($u->status === User::STATUS_ACTIVE && ! $u->mfa_secret) {
                $u->forceFill(['mfa_secret' => 'JBSWY3DPEHPK3PXPJBSWY3DPEHPK3PXP', 'mfa_confirmed_at' => now()])->save();
            }
        });
    }

    public function invited(): static
    {
        return $this->state(fn () => ['status' => User::STATUS_INVITED, 'password' => null]);
    }
}
