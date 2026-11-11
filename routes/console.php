<?php

use App\Console\Commands\ResetDemo;
use App\Jobs\SendAppointmentReminders;
use Illuminate\Support\Facades\Schedule;

// Appointment reminders. The job itself is idempotent (atomic claim per appointment);
// withoutOverlapping() also stops a slow run from overlapping the next one.
Schedule::job(new SendAppointmentReminders)
    ->everyFiveMinutes()
    ->withoutOverlapping(10)
    ->onOneServer();

// Public demo only: back to fresh demo data every night (the command refuses outside demo mode).
Schedule::command(ResetDemo::class)
    ->dailyAt('03:30')
    ->timezone('Asia/Kolkata')
    ->when(fn (): bool => (bool) config('clinicos.demo'))
    ->onOneServer();
