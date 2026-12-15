<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => User::ROLE_STAFF,
            'remember_token' => Str::random(10),
        ];
    }

    public function supervisor(): static
    {
        return $this->state(['role' => User::ROLE_SUPERVISOR]);
    }

    public function staff(): static
    {
        return $this->state(['role' => User::ROLE_STAFF]);
    }

    public function controller(): static
    {
        return $this->state(['role' => User::ROLE_CONTROLLER]);
    }
}
