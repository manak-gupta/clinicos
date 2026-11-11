<?php

namespace Database\Factories;

use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Clinic>
 */
class ClinicFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->lastName().' '.fake()->randomElement(['Dental Care', 'Family Clinic', 'Physiotherapy Centre']);

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999999),
            'specialty_type' => 'MedicalClinic',
            'tagline' => 'Caring for families since '.fake()->numberBetween(1995, 2020),
            'phone' => '+91 98'.fake()->numerify('########'),
            'email' => fake()->unique()->safeEmail(),
            'address' => 'SCO '.fake()->numberBetween(1, 400).', Sector '.fake()->numberBetween(1, 80),
            'city' => fake()->randomElement(['Mohali', 'Chandigarh', 'Panchkula']),
            'timezone' => 'Asia/Kolkata',
            'about' => fake()->paragraph(),
        ];
    }
}
