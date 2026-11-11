<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AppointmentStatusControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_receptionist_cancels_an_appointment(): void
    {
        $this->freezeTime();
        $appointment = Appointment::factory()->create();
        $receptionist = User::factory()->for($appointment->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)
            ->from(route('app.dashboard'))
            ->patch(route('app.appointments.status', $appointment), ['status' => 'cancelled']);

        $response->assertRedirectToRoute('app.dashboard');
        $response->assertSessionHas('status', 'Appointment marked as Cancelled.');
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
        $this->assertSame(now()->toDateTimeString(), $appointment->fresh()->cancelled_at->toDateTimeString());
    }

    public function test_doctor_cannot_cancel_a_booking(): void
    {
        $doctorUser = User::factory()->withDoctorProfile()->create();
        $appointment = Appointment::factory()->for($doctorUser->clinic)->for($doctorUser->doctor)->create();

        $response = $this->actingAs($doctorUser)->patch(route('app.appointments.status', $appointment), ['status' => 'cancelled']);

        $response->assertForbidden();
        $this->assertSame(AppointmentStatus::Booked, $appointment->fresh()->status);
    }

    public function test_another_clinics_appointment_returns_404(): void
    {
        $appointment = Appointment::factory()->create();
        $outsider = User::factory()->admin()->create();

        $response = $this->actingAs($outsider)->patch(route('app.appointments.status', $appointment), ['status' => 'cancelled']);

        $response->assertNotFound();
        $this->assertSame(AppointmentStatus::Booked, $appointment->fresh()->status);
    }

    public function test_rejects_setting_an_appointment_back_to_booked(): void
    {
        $appointment = Appointment::factory()->create(['status' => AppointmentStatus::Confirmed]);
        $admin = User::factory()->for($appointment->clinic)->admin()->create();

        $response = $this->actingAs($admin)->patch(route('app.appointments.status', $appointment), ['status' => 'booked']);

        $response->assertSessionHasErrors(['status' => 'The selected status is invalid.']);
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }
}
