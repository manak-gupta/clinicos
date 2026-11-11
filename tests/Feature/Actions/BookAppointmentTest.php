<?php

namespace Tests\Feature\Actions;

use App\Actions\BookAppointment;
use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class BookAppointmentTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function mondayAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2026-11-16 {$time}", 'Asia/Kolkata');
    }

    public function test_books_a_new_patient_and_stores_the_time_in_utc(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();

        $appointment = app(BookAppointment::class)->handle($doctor, $this->mondayAt('10:20'), [
            'name' => 'Asha Verma',
            'phone' => '98765 43210',
            'email' => 'asha@example.com',
            'reason' => 'Toothache',
        ], AppointmentSource::Online);

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'clinic_id' => $doctor->clinic_id,
            'doctor_id' => $doctor->id,
            'starts_at' => '2026-11-16 04:50:00',
            'ends_at' => '2026-11-16 05:10:00',
            'status' => AppointmentStatus::Booked->value,
            'source' => AppointmentSource::Online->value,
        ]);
        $this->assertDatabaseHas('patients', [
            'id' => $appointment->patient_id,
            'clinic_id' => $doctor->clinic_id,
            'name' => 'Asha Verma',
            'phone' => '+919876543210',
            'consent_version' => BookAppointment::CONSENT_VERSION,
            'consent_given_at' => '2026-11-16 02:30:00',
        ]);

        Notification::assertSentTo($appointment->patient, AppointmentConfirmed::class, fn (AppointmentConfirmed $n): bool => $n->appointment->is($appointment));
    }

    public function test_matches_a_returning_patient_by_phone_in_any_format(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();
        $patient = Patient::factory()->for($doctor->clinic)->create(['phone' => '+919876543210']);

        $appointment = app(BookAppointment::class)->handle($doctor, $this->mondayAt('10:20'), [
            'name' => $patient->name,
            'phone' => '+91-98765-43210',
        ], AppointmentSource::FrontDesk);

        $this->assertTrue($appointment->patient->is($patient));
        $this->assertSame(1, Patient::query()->where('clinic_id', $doctor->clinic_id)->count());
    }

    public function test_keeps_patients_with_the_same_phone_separate_per_clinic(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();
        $otherClinicPatient = Patient::factory()->create(['phone' => '+919876543210']);

        $appointment = app(BookAppointment::class)->handle($doctor, $this->mondayAt('10:20'), [
            'name' => 'Asha Verma',
            'phone' => '9876543210',
        ], AppointmentSource::Online);

        $this->assertFalse($appointment->patient->is($otherClinicPatient));
        $this->assertSame($doctor->clinic_id, $appointment->patient->clinic_id);
    }

    public function test_rejects_a_taken_slot_without_booking_or_notifying(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt($this->mondayAt('10:20'))->create();

        try {
            app(BookAppointment::class)->handle($doctor, $this->mondayAt('10:20'), ['name' => 'Asha Verma', 'phone' => '9876543210'], AppointmentSource::Online);
            $this->fail('Expected SlotUnavailableException.');
        } catch (SlotUnavailableException) {
        }

        $this->assertSame(1, Appointment::query()->count());
        $this->assertDatabaseMissing('patients', ['phone' => '+919876543210']);
        Notification::assertNothingSent();
    }

    public function test_rejects_a_time_that_is_not_on_the_doctors_schedule(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();

        $this->expectException(SlotUnavailableException::class);

        app(BookAppointment::class)->handle($doctor, $this->mondayAt('15:00'), ['name' => 'Asha Verma', 'phone' => '9876543210'], AppointmentSource::Online);
    }
}
