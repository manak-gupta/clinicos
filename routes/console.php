<?php

use App\Jobs\SendAppointmentReminders;
use Illuminate\Support\Facades\Schedule;

// Appointment reminders. The job itself is idempotent (atomic claim per appointment);
// withoutOverlapping() also stops a slow run from overlapping the next one.
Schedule::job(new SendAppointmentReminders)
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->onOneServer();
