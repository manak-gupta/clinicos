<?php

namespace App\Policies;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->clinic_id !== null;
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->belongsToClinicOf($appointment);
    }

    /**
     * Booking on behalf of a patient (phone or walk-in): the front desk and admins.
     */
    public function create(User $user): bool
    {
        return $user->clinic_id !== null && $user->role->canManageAppointments();
    }

    /**
     * Admins and receptionists may set any status. Doctors may only close out their OWN
     * appointments (completed / no-show); they don't cancel or confirm bookings.
     */
    public function updateStatus(User $user, Appointment $appointment, AppointmentStatus $to): bool
    {
        if (! $user->belongsToClinicOf($appointment) || ! $appointment->status->canTransitionTo($to)) {
            return false;
        }

        // A visit can't be marked done or missed before it has happened.
        if (in_array($to, [AppointmentStatus::Completed, AppointmentStatus::NoShow], true) && ! $appointment->hasStarted()) {
            return false;
        }

        if ($user->role === Role::Doctor) {
            return $this->isTreatingDoctor($user, $appointment)
                && in_array($to, [AppointmentStatus::Completed, AppointmentStatus::NoShow], true);
        }

        return true;
    }

    /**
     * Only the doctor who saw the patient writes the visit note, once the visit has started.
     */
    public function writeVisitNote(User $user, Appointment $appointment): bool
    {
        return $user->belongsToClinicOf($appointment)
            && $user->role === Role::Doctor
            && $this->isTreatingDoctor($user, $appointment)
            && $appointment->status !== AppointmentStatus::Cancelled
            && $appointment->hasStarted();
    }

    private function isTreatingDoctor(User $user, Appointment $appointment): bool
    {
        return $appointment->doctor?->user_id === $user->id;
    }
}
