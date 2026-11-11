<?php

namespace Tests\Feature\Jobs;

use App\Jobs\SendAppointmentReminders;
use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class SendAppointmentRemindersTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_reminds_patients_of_appointments_in_the_next_24_hours(): void
    {
        $this->freezeTime();
        Notification::fake([AppointmentReminder::class]);
        $tomorrow = Appointment::factory()->startingAt(now()->addHours(20))->create();
        $nextWeek = Appointment::factory()->startingAt(now()->addDays(7))->create();
        $cancelled = Appointment::factory()->startingAt(now()->addHours(20))->cancelled()->create();

        (new SendAppointmentReminders)->handle();

        Notification::assertSentTo($tomorrow->patient, AppointmentReminder::class, fn (AppointmentReminder $n): bool => $n->appointment->is($tomorrow));
        Notification::assertNotSentTo($nextWeek->patient, AppointmentReminder::class);
        Notification::assertNotSentTo($cancelled->patient, AppointmentReminder::class);
        $this->assertSame(now()->toDateTimeString(), $tomorrow->fresh()->reminder_sent_at->toDateTimeString());
        $this->assertNull($nextWeek->fresh()->reminder_sent_at);
    }

    public function test_running_twice_sends_each_reminder_once(): void
    {
        Notification::fake([AppointmentReminder::class]);
        $appointment = Appointment::factory()->startingAt(now()->addHours(20))->create();

        (new SendAppointmentReminders)->handle();
        (new SendAppointmentReminders)->handle();

        Notification::assertSentToTimes($appointment->patient, AppointmentReminder::class, 1);
    }

    public function test_reminds_across_all_clinics(): void
    {
        Notification::fake([AppointmentReminder::class]);
        $first = Appointment::factory()->startingAt(now()->addHours(3))->create();
        $second = Appointment::factory()->startingAt(now()->addHours(3))->create();

        (new SendAppointmentReminders)->handle();

        Notification::assertSentTo($first->patient, AppointmentReminder::class);
        Notification::assertSentTo($second->patient, AppointmentReminder::class);
    }

    public function test_is_scheduled_every_five_minutes_without_overlapping(): void
    {
        $event = collect(app(Schedule::class)->events())
            ->first(fn (Event $event): bool => $event->description === SendAppointmentReminders::class);

        $this->assertSame('*/5 * * * *', $event->expression);
        $this->assertTrue($event->withoutOverlapping);
    }
}
