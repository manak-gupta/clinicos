<?php

namespace Tests\Feature\Models;

use App\Models\Appointment;
use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AppointmentTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function slot(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-11-16 10:20', 'Asia/Kolkata');
    }

    public function test_database_rejects_a_second_live_appointment_in_the_same_slot(): void
    {
        $doctor = Doctor::factory()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->create();
    }

    public function test_database_allows_rebooking_a_cancelled_slot(): void
    {
        $doctor = Doctor::factory()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->create()->cancel();

        $rebooked = Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->create();

        $this->assertModelExists($rebooked);
    }

    public function test_cancelling_frees_the_slot_even_after_several_cancellations(): void
    {
        $doctor = Doctor::factory()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->cancelled()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->cancelled()->create();

        $live = Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->slot())->create();

        $this->assertModelExists($live);
    }

    public function test_stores_a_clinic_time_as_the_same_instant_in_utc(): void
    {
        $appointment = Appointment::factory()->startingAt($this->slot())->create();

        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'starts_at' => '2026-11-16 04:50:00']);
        $this->assertSame('10:20', $appointment->fresh()->starts_at->setTimezone('Asia/Kolkata')->format('H:i'));
    }

    public function test_visit_counts_as_started_from_fifteen_minutes_before_its_time(): void
    {
        $appointment = Appointment::factory()->startingAt($this->slot())->create();

        $this->travelTo($this->slot()->subMinutes(16));
        $this->assertFalse($appointment->hasStarted());

        $this->travelTo($this->slot()->subMinutes(15));
        $this->assertTrue($appointment->hasStarted());
    }
}
