<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Enums\AppointmentSource;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function mondayAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2026-11-16 {$time}", 'Asia/Kolkata');
    }

    public function test_receptionist_books_a_front_desk_appointment(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        Notification::fake([AppointmentConfirmed::class]);
        $doctor = Doctor::factory()->withStandardHours()->create();
        $receptionist = User::factory()->for($doctor->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->post(route('app.appointments.store'), [
            'doctor_id' => $doctor->id,
            'slot' => '2026-11-16 17:20',
            'name' => 'Walk-in Patient',
            'phone' => '9876543210',
            'consent' => '1',
        ]);

        $response->assertRedirectToRoute('app.appointments.index', ['date' => '2026-11-16']);
        $response->assertSessionHas('status', "Booked Walk-in Patient with {$doctor->name} at 5:20 PM.");
        $appointment = Appointment::query()->sole();
        $this->assertSame(AppointmentSource::FrontDesk, $appointment->source);
        Notification::assertSentTo($appointment->patient, AppointmentConfirmed::class);
    }

    public function test_doctor_cannot_book_appointments(): void
    {
        $doctorUser = User::factory()->withDoctorProfile()->create();

        $this->actingAs($doctorUser)->get(route('app.appointments.create'))->assertForbidden();
    }

    public function test_doctor_sees_only_their_own_appointments(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        $doctorUser = User::factory()->withDoctorProfile()->create();
        $colleague = Doctor::factory()->for($doctorUser->clinic)->create();
        Appointment::factory()->for($doctorUser->clinic)->for($doctorUser->doctor)->startingAt($this->mondayAt('10:00'))->create(['reason' => 'Mine to see']);
        Appointment::factory()->for($doctorUser->clinic)->for($colleague)->startingAt($this->mondayAt('10:00'))->create(['reason' => 'Colleague patient']);

        $response = $this->actingAs($doctorUser)->get(route('app.appointments.index', ['date' => '2026-11-16', 'doctor' => $colleague->id]));

        $response->assertOk();
        $response->assertSee('Mine to see');
        $response->assertDontSee('Colleague patient');
    }

    public function test_day_view_shows_only_this_clinics_appointments_in_clinic_time(): void
    {
        $this->travelTo($this->mondayAt('08:00'));
        $mine = Appointment::factory()->startingAt($this->mondayAt('17:40'))->create(['reason' => 'Our patient']);
        Appointment::factory()->startingAt($this->mondayAt('17:40'))->create(['reason' => 'Other clinic patient']);
        $admin = User::factory()->for($mine->clinic)->admin()->create();

        $response = $this->actingAs($admin)->get(route('app.appointments.index', ['date' => '2026-11-16']));

        $response->assertOk();
        $response->assertSee('Our patient');
        $response->assertSee('5:40 PM');
        $response->assertDontSee('Other clinic patient');
    }
}
