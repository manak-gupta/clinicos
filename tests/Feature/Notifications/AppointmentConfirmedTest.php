<?php

namespace Tests\Feature\Notifications;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use App\Notifications\AppointmentConfirmed;
use App\Notifications\Channels\WhatsAppChannel;
use App\Services\WhatsApp\WhatsAppClient;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Mockery;
use Tests\TestCase;

class AppointmentConfirmedTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_sends_a_whatsapp_message_with_the_time_in_clinic_time_and_a_cancel_link(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'Sunrise Dental Clinic']);
        $patient = Patient::factory()->for($clinic)->create(['name' => 'Asha Verma', 'phone' => '+919876543210', 'email' => null]);
        $appointment = Appointment::factory()->for($clinic)->for($patient)
            ->startingAt(CarbonImmutable::parse('2026-11-16 10:20', 'Asia/Kolkata'))->create();
        $this->mock(WhatsAppClient::class)->shouldReceive('send')->once()->with(
            '+919876543210',
            Mockery::on(fn (string $message): bool => str_contains($message, 'Hi Asha Verma')
                && str_contains($message, 'Sunrise Dental Clinic')
                && str_contains($message, 'Mon 16 Nov, 10:20 AM')
                && str_contains($message, "/c/{$clinic->slug}/appointments/{$appointment->id}?expires=")
                && str_contains($message, '&signature=')),
        );

        $patient->notify(new AppointmentConfirmed($appointment));
    }

    public function test_sends_email_only_to_patients_who_gave_one(): void
    {
        $withEmail = Patient::factory()->make(['email' => 'asha@example.com']);
        $withoutEmail = Patient::factory()->make(['email' => null]);
        $notification = new AppointmentConfirmed(Appointment::factory()->make());

        $this->assertSame([WhatsAppChannel::class, 'mail'], $notification->via($withEmail));
        $this->assertSame([WhatsAppChannel::class], $notification->via($withoutEmail));
    }

    public function test_escapes_the_patient_name_in_the_email(): void
    {
        $patient = Patient::factory()->create(['name' => "O'Brien <script>alert('xss')</script>"]);
        $appointment = Appointment::factory()->for($patient->clinic)->for($patient)->create();

        $html = (string) (new AppointmentConfirmed($appointment))->toMail($patient)->render();

        $this->assertStringContainsString('&lt;script&gt;', $html);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $html);
    }
}
