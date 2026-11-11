<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;

/**
 * Every check also compares clinic_id: a second layer behind the BelongsToClinic global scope.
 */
class PatientPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->clinic_id !== null;
    }

    /**
     * Demographics and contact details: all staff of the clinic.
     */
    public function view(User $user, Patient $patient): bool
    {
        return $user->belongsToClinicOf($patient);
    }

    /**
     * Clinical notes, diagnoses and prescriptions: doctors and admins only, never the front desk.
     */
    public function viewClinicalRecords(User $user, Patient $patient): bool
    {
        return $user->belongsToClinicOf($patient) && $user->role->canSeeClinicalRecords();
    }

    public function create(User $user): bool
    {
        return $user->clinic_id !== null && $user->role->canManageAppointments();
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->belongsToClinicOf($patient) && $user->role->canManageAppointments();
    }
}
