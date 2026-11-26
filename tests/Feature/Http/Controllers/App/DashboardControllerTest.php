<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    private function mondayAt(string $time): CarbonImmutable
    {
        return CarbonImmutable::parse("2026-11-16 {$time}", 'Asia/Kolkata');
    }

    public function test_shows_todays_schedule_for_the_clinic_only(): void
    {
        $this->travelTo($this->mondayAt('09:00'));
        $today = Appointment::factory()->startingAt($this->mondayAt('10:00'))->create(['reason' => 'Today here']);
        Appointment::factory()->for($today->clinic)->for($today->doctor)->startingAt($this->mondayAt('10:00')->addDay())->create(['reason' => 'Tomorrow here']);
        Appointment::factory()->startingAt($this->mondayAt('10:00'))->create(['reason' => 'Today elsewhere']);
        $receptionist = User::factory()->for($today->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.dashboard'));

        $response->assertOk();
        $response->assertSee('Today here');
        $response->assertDontSee('Tomorrow here');
        $response->assertDontSee('Today elsewhere');
        $response->assertViewHas('stats', ['today' => 1, 'remaining' => 1, 'week' => 2, 'noShows30d' => 0]);
    }

    public function test_greets_a_doctor_by_title_and_surname(): void
    {
        $this->travelTo($this->mondayAt('09:00'));
        $doctor = User::factory()->withDoctorProfile()->create(['name' => 'Dr. Rohan Kapoor']);

        $response = $this->actingAs($doctor)->get(route('app.dashboard'));

        $response->assertOk();
        $response->assertSee('Good morning, Dr. Kapoor');
    }

    public function test_late_evening_appointment_belongs_to_the_clinics_day_not_the_utc_day(): void
    {
        $this->travelTo($this->mondayAt('09:00'));
        $appointment = Appointment::factory()->startingAt($this->mondayAt('19:40'))->create(['reason' => 'Evening visit']);
        $receptionist = User::factory()->for($appointment->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.dashboard'));

        $response->assertSee('Evening visit');
        $response->assertSee('7:40 PM');
    }
}
