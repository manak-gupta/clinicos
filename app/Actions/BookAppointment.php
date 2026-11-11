<?php

namespace App\Actions;

use App\Enums\AppointmentSource;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Notifications\AppointmentConfirmed;
use App\Services\SlotFinder;
use App\Support\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Books an appointment for a new or returning patient (matched by phone within the clinic).
 *
 * The slot check here gives a friendly error in the normal case, but it can't prevent a race:
 * two people can pass it at the same moment. The database's unique index is the real guard;
 * the loser of a race gets the same friendly error instead of a 500.
 */
class BookAppointment
{
    public const CONSENT_VERSION = '2026-11';

    public function __construct(private readonly SlotFinder $slots) {}

    /**
     * @param  array{name: string, phone: string, email?: ?string, reason?: ?string}  $patientDetails
     */
    public function handle(Doctor $doctor, CarbonImmutable $startsAt, array $patientDetails, AppointmentSource $source): Appointment
    {
        if (! $this->slots->isAvailable($doctor, $startsAt)) {
            throw new SlotUnavailableException;
        }

        try {
            $appointment = DB::transaction(function () use ($doctor, $startsAt, $patientDetails, $source): Appointment {
                $phone = PhoneNumber::normalize($patientDetails['phone']);
                $patient = Patient::query()->where('clinic_id', $doctor->clinic_id)->where('phone', $phone)->first()
                    ?? (new Patient)->forceFill(['phone' => $phone]);
                $patient->fill(['name' => $patientDetails['name'], 'email' => $patientDetails['email'] ?? $patient->email]);
                $patient->forceFill([
                    'clinic_id' => $doctor->clinic_id,
                    'consent_given_at' => now(),
                    'consent_version' => self::CONSENT_VERSION,
                ])->save();

                $appointment = new Appointment([
                    'doctor_id' => $doctor->id,
                    'patient_id' => $patient->id,
                    'starts_at' => $startsAt->utc(),
                    'ends_at' => $startsAt->addMinutes($doctor->slot_minutes)->utc(),
                    'source' => $source,
                    'reason' => $patientDetails['reason'] ?? null,
                ]);
                $appointment->forceFill(['clinic_id' => $doctor->clinic_id])->save();

                return $appointment;
            });
        } catch (UniqueConstraintViolationException) {
            throw new SlotUnavailableException;
        }

        $appointment->patient->notify(new AppointmentConfirmed($appointment));

        return $appointment;
    }
}
