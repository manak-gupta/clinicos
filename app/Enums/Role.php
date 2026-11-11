<?php

namespace App\Enums;

/**
 * Staff roles within one clinic. Least privilege: receptionists run the front desk
 * (bookings, contact details) but never see clinical notes.
 */
enum Role: string
{
    case Admin = 'admin';
    case Doctor = 'doctor';
    case Receptionist = 'receptionist';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Clinic admin',
            self::Doctor => 'Doctor',
            self::Receptionist => 'Receptionist',
        };
    }

    public function canSeeClinicalRecords(): bool
    {
        return $this !== self::Receptionist;
    }

    public function canManageAppointments(): bool
    {
        return $this !== self::Doctor;
    }
}
