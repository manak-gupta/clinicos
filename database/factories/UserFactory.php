<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'role' => Role::Receptionist,
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Admin]);
    }

    public function doctor(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Doctor]);
    }

    public function receptionist(): static
    {
        return $this->state(fn (array $attributes) => ['role' => Role::Receptionist]);
    }

    /**
     * A doctor login with its doctor profile (same clinic), working standard hours.
     */
    public function withDoctorProfile(): static
    {
        return $this->doctor()->afterCreating(function (User $user): void {
            Doctor::factory()->for($user->clinic)->for($user)->withStandardHours()->create(['name' => $user->name]);
        });
    }

    public function withRole(Role $role): static
    {
        return $this->state(fn (array $attributes) => ['role' => $role]);
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
