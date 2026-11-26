<?php

namespace Tests\Feature\Http\Controllers;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Doctor;
use App\Notifications\AppointmentConfirmed;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class BookingControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * A clinic with one doctor on standard hours, at 08:00 on Monday 16 November (clinic time).
     */
    private function clinicWithDoctor(): Doctor
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-16 08:00', 'Asia/Kolkata'));

        return Doctor::factory()->withStandardHours()->create();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function bookingForm(Doctor $doctor, array $overrides = []): array
    {
        return [
            'doctor_id' => $doctor->id,
            'slot' => '2026-11-16 10:20',
            'name' => 'Asha Verma',
            'phone' => '98765 43210',
            'email' => 'asha@example.com',
            'reason' => 'Toothache',
            'consent' => '1',
            ...$overrides,
        ];
    }

    private function signedBookingUrl(Clinic $clinic, Appointment $appointment): string
    {
        return URL::temporarySignedRoute('booking.show', now()->addDay(), ['clinic' => $clinic->slug, 'appointment' => $appointment->id]);
    }

    public function test_booking_page_lists_the_doctors_free_times(): void
    {
        $doctor = $this->clinicWithDoctor();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt(CarbonImmutable::parse('2026-11-16 10:20', 'Asia/Kolkata'))->create();

        $response = $this->get(route('booking.create', [$doctor->clinic, 'doctor' => $doctor->id, 'date' => '2026-11-16']));

        $response->assertOk();
        $response->assertSee('value="2026-11-16 10:00"', false);
        $response->assertDontSee('value="2026-11-16 10:20"', false);
    }

    public function test_valid_booking_creates_the_appointment_and_opens_its_confirmation_page(): void
    {
        $doctor = $this->clinicWithDoctor();
        Notification::fake([AppointmentConfirmed::class]);

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor));

        $appointment = Appointment::query()->sole();
        $response->assertRedirectContains("/c/{$doctor->clinic->slug}/appointments/{$appointment->id}?expires=");
        $response->assertSessionHas('status', 'Your appointment is booked.');
        $this->assertSame(AppointmentSource::Online, $appointment->source);
        $this->assertSame('2026-11-16 04:50:00', $appointment->starts_at->toDateTimeString());
        Notification::assertSentTo($appointment->patient, AppointmentConfirmed::class);
    }

    public function test_empty_form_shows_the_required_field_messages(): void
    {
        $doctor = $this->clinicWithDoctor();

        $response = $this->post(route('booking.store', $doctor->clinic), []);

        $response->assertSessionHasErrors([
            'slot' => 'Please choose a time.',
            'name' => 'The name field is required.',
            'phone' => 'The phone field is required.',
            'consent' => 'Please agree to the privacy notice so the clinic can store your booking.',
        ]);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_rejects_booking_without_privacy_consent(): void
    {
        $doctor = $this->clinicWithDoctor();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor, ['consent' => null]));

        $response->assertSessionHasErrors(['consent' => 'Please agree to the privacy notice so the clinic can store your booking.']);
        $this->assertDatabaseCount('appointments', 0);
        $this->assertDatabaseCount('patients', 0);
    }

    public function test_rejects_an_invalid_phone_number(): void
    {
        $doctor = $this->clinicWithDoctor();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor, ['phone' => 'call me']));

        $response->assertSessionHasErrors(['phone' => 'Enter a valid mobile number, e.g. +91 98765 43210.']);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_rejects_a_bot_that_fills_the_honeypot_field(): void
    {
        $doctor = $this->clinicWithDoctor();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor, ['website' => 'https://spam.example']));

        $response->assertSessionHasErrors(['website' => 'Something went wrong. Please try again.']);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_rejects_a_doctor_from_another_clinic(): void
    {
        $doctor = $this->clinicWithDoctor();
        $otherClinicsDoctor = Doctor::factory()->withStandardHours()->create();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($otherClinicsDoctor));

        $response->assertSessionHasErrors('doctor_id');
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_tells_the_patient_when_the_chosen_doctor_cannot_be_booked(): void
    {
        $doctor = $this->clinicWithDoctor();
        $otherClinicsDoctor = Doctor::factory()->withStandardHours()->create();

        $response = $this->from(route('booking.create', $doctor->clinic))
            ->followingRedirects()
            ->post(route('booking.store', $doctor->clinic), $this->bookingForm($otherClinicsDoctor));

        $response->assertOk();
        $response->assertSee('That doctor isn’t taking online bookings. Please choose another doctor above.');
    }

    public function test_rejects_a_date_beyond_the_online_booking_window(): void
    {
        $doctor = $this->clinicWithDoctor();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor, ['slot' => '2027-01-18 10:20']));

        $response->assertSessionHasErrors(['slot' => 'Online booking is open for the next 30 days. Please call the clinic for later dates.']);
        $this->assertDatabaseCount('appointments', 0);
    }

    public function test_taken_slot_shows_a_friendly_message(): void
    {
        $doctor = $this->clinicWithDoctor();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt(CarbonImmutable::parse('2026-11-16 10:20', 'Asia/Kolkata'))->create();

        $response = $this->post(route('booking.store', $doctor->clinic), $this->bookingForm($doctor));

        $response->assertSessionHasErrors('slot');
        $this->assertDatabaseCount('appointments', 1);
    }

    public function test_limits_booking_attempts_to_six_per_minute_per_ip(): void
    {
        $doctor = $this->clinicWithDoctor();

        foreach (range(1, 6) as $attempt) {
            $this->post(route('booking.store', $doctor->clinic), [])->assertRedirect();
        }
        $response = $this->post(route('booking.store', $doctor->clinic), []);

        $response->assertTooManyRequests();
    }

    public function test_confirmation_page_requires_a_valid_signature(): void
    {
        $doctor = $this->clinicWithDoctor();
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)->create();

        $response = $this->get(route('booking.show', [$doctor->clinic, $appointment]));

        $response->assertForbidden();
    }

    public function test_confirmation_page_shows_the_appointment_in_clinic_time(): void
    {
        $doctor = $this->clinicWithDoctor();
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt(CarbonImmutable::parse('2026-11-16 10:20', 'Asia/Kolkata'))->create();

        $response = $this->get($this->signedBookingUrl($doctor->clinic, $appointment));

        $response->assertOk();
        $response->assertSee('Monday 16 November 2026, 10:20 AM');
        $response->assertSee('Cancel this appointment');
    }

    public function test_signed_link_cannot_open_an_appointment_through_another_clinics_address(): void
    {
        $doctor = $this->clinicWithDoctor();
        $otherClinic = Clinic::factory()->create();
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)->create();

        $response = $this->get($this->signedBookingUrl($otherClinic, $appointment));

        $response->assertNotFound();
    }

    public function test_patient_cancels_through_the_signed_link(): void
    {
        $doctor = $this->clinicWithDoctor();
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)->create();

        $response = $this->delete($this->signedBookingUrl($doctor->clinic, $appointment));

        $response->assertRedirect();
        $response->assertSessionHas('status', 'Your appointment has been cancelled.');
        $this->assertSame(AppointmentStatus::Cancelled, $appointment->fresh()->status);
        $this->assertNotNull($appointment->fresh()->cancelled_at);
    }

    public function test_past_appointment_cannot_be_cancelled(): void
    {
        $doctor = $this->clinicWithDoctor();
        $appointment = Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt(now()->subDay())->create();

        $this->delete($this->signedBookingUrl($doctor->clinic, $appointment));

        $this->assertSame(AppointmentStatus::Booked, $appointment->fresh()->status);
    }
}
