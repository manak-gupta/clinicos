<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\DoctorSchedule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Doctor>
 */
class DoctorFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'name' => 'Dr. '.fake()->name(),
            'specialty' => fake()->randomElement(['General Dentist', 'Orthodontist', 'Physiotherapist', 'General Physician']),
            'qualification' => fake()->randomElement(['BDS', 'BDS, MDS', 'BPT, MPT', 'MBBS']),
            'bio' => fake()->sentence(12),
            'slot_minutes' => 20,
            'is_active' => true,
        ];
    }

    /**
     * Works Monday to Saturday, 10:00-14:00 and 17:00-20:00 (clinic time).
     */
    public function withStandardHours(): static
    {
        return $this->afterCreating(function (Doctor $doctor): void {
            foreach (range(1, 6) as $weekday) {
                DoctorSchedule::factory()->for($doctor)->create(['weekday' => $weekday, 'starts_at' => '10:00', 'ends_at' => '14:00']);
                DoctorSchedule::factory()->for($doctor)->create(['weekday' => $weekday, 'starts_at' => '17:00', 'ends_at' => '20:00']);
            }
        });
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }
}
