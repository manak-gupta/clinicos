<?php

namespace App\Models;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Models\Concerns\BelongsToClinic;
use App\Models\Concerns\StoresDatesInUtc;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Times are stored in UTC and shown in the clinic's timezone.
 */
#[Fillable(['doctor_id', 'patient_id', 'starts_at', 'ends_at', 'status', 'source', 'reason'])]
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use BelongsToClinic, HasFactory, StoresDatesInUtc;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'booked',
        'source' => 'online',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'reminder_sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'status' => AppointmentStatus::class,
            'source' => AppointmentSource::class,
        ];
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return HasOne<VisitNote, $this>
     */
    public function visitNote(): HasOne
    {
        return $this->hasOne(VisitNote::class);
    }

    /**
     * Appointments that still occupy their slot.
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->whereIn('status', AppointmentStatus::active());
    }

    /**
     * Minutes before the start time from which a visit can be closed out (patients arrive early).
     */
    public const int EARLY_ARRIVAL_MINUTES = 15;

    /**
     * Whether the visit is under way (or about to be), so it can be marked done or missed.
     */
    public function hasStarted(): bool
    {
        return $this->starts_at->lessThanOrEqualTo(now()->addMinutes(self::EARLY_ARRIVAL_MINUTES));
    }

    public function cancel(): void
    {
        $this->forceFill(['status' => AppointmentStatus::Cancelled, 'cancelled_at' => now()])->save();
    }
}
