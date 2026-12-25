<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected static ?string $motDePasse = null;

    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'password' => static::$motDePasse ??= Hash::make('Motdepasse2026'),
            'role' => 'membre',
        ];
    }

    public function role(string $role): static
    {
        return $this->state(['role' => $role]);
    }
}
