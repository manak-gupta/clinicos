<?php

namespace Database\Factories;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Models\Patient;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Doctor and patient are created in the same clinic as the appointment.
 *
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startsAt = now()->addDays(fake()->numberBetween(1, 10))->setTime(fake()->numberBetween(10, 13), 0);

        return [
            'clinic_id' => Clinic::factory(),
            'doctor_id' => fn (array $attributes) => Doctor::factory()->create(['clinic_id' => $attributes['clinic_id']])->id,
            'patient_id' => fn (array $attributes) => Patient::factory()->create(['clinic_id' => $attributes['clinic_id']])->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->copy()->addMinutes(20),
            'status' => AppointmentStatus::Booked,
            'source' => AppointmentSource::Online,
            'reason' => fake()->randomElement(['Toothache', 'Routine check-up', 'Back pain', 'Follow-up visit']),
        ];
    }

    public function startingAt(\DateTimeInterface $startsAt, int $minutes = 20): static
    {
        return $this->state(fn (array $attributes) => [
            'starts_at' => $startsAt,
            'ends_at' => CarbonImmutable::instance($startsAt)->addMinutes($minutes),
        ]);
    }

    public function cancelled(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now()]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AppointmentStatus::Completed]);
    }
}
