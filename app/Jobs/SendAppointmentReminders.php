<?php

namespace App\Jobs;

use App\Models\Appointment;
use App\Notifications\AppointmentReminder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Runs every five minutes (see routes/console.php): reminds patients whose appointment starts
 * in the next ~24 hours and who haven't been reminded yet.
 *
 * Idempotent by design: each appointment is CLAIMED with a single conditional UPDATE
 * (reminder_sent_at IS NULL -> now). Only the run whose update changed the row sends the
 * reminder, so overlapping runs or retries can never send it twice.
 */
class SendAppointmentReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        // Spans all clinics on purpose: no tenant is set for scheduled jobs.
        Appointment::query()
            ->active()
            ->whereNull('reminder_sent_at')
            ->whereBetween('starts_at', [now(), now()->addHours(24)])
            ->with(['patient', 'doctor', 'clinic'])
            ->chunkById(200, function ($appointments): void {
                foreach ($appointments as $appointment) {
                    $claimed = Appointment::query()
                        ->whereKey($appointment->id)
                        ->whereNull('reminder_sent_at')
                        ->update(['reminder_sent_at' => now()]);

                    if ($claimed === 1) {
                        $appointment->patient->notify(new AppointmentReminder($appointment));
                    }
                }
            });
    }
}
