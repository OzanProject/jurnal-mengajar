<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'nip' => fake()->numerify('198#########100#'),
            'email' => fake()->unique()->safeEmail(),
            'phone' => '628'.fake()->numerify('##########'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Guru,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Admin]);
    }

    public function kepsek(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Kepsek]);
    }

    public function guru(): static
    {
        return $this->state(fn (): array => ['role' => UserRole::Guru]);
    }

    public function pembina(): static
    {
        return $this->state(fn (): array => [
            'role' => UserRole::Pembina,
            'nip' => null,
            'coach_institution' => 'Pelatih Eksternal',
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
