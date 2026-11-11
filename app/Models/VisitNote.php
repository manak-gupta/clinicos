<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use Database\Factories\VisitNoteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A doctor's clinical record of a visit. The clinical fields are encrypted at rest with the
 * application key: a leaked database dump or backup doesn't expose them. Encryption is not
 * access control, so the VisitNotePolicy still decides who may read them.
 */
#[Fillable(['notes', 'diagnosis', 'prescription'])]
#[Hidden(['notes', 'diagnosis', 'prescription'])]
class VisitNote extends Model
{
    /** @use HasFactory<VisitNoteFactory> */
    use BelongsToClinic, HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'notes' => 'encrypted',
            'diagnosis' => 'encrypted',
            'prescription' => 'encrypted',
        ];
    }

    /**
     * @return BelongsTo<Appointment, $this>
     */
    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * @return BelongsTo<Patient, $this>
     */
    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /**
     * @return BelongsTo<Doctor, $this>
     */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }
}
