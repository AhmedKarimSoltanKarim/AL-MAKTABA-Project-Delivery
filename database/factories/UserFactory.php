<?php

namespace Database\Factories;

use App\Enums\RoleType;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password = null;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role_type' => RoleType::Visitor,
            'phone' => fake()->phoneNumber(),
            'address' => fake()->address(),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function member(): static
    {
        return $this->state(fn () => [
            'role_type' => RoleType::Member,
            'membership_number' => 'MBR-' . fake()->unique()->numerify('##-######'),
        ]);
    }

    public function librarian(): static
    {
        return $this->state(fn () => ['role_type' => RoleType::Librarian]);
    }

    public function admin(): static
    {
        return $this->state(fn () => ['role_type' => RoleType::Admin]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}
