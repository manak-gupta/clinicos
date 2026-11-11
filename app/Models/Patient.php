<?php

namespace App\Models;

use App\Models\Concerns\BelongsToClinic;
use App\Support\PhoneNumber;
use Database\Factories\PatientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'phone', 'email', 'date_of_birth', 'gender'])]
class Patient extends Model
{
    /** @use HasFactory<PatientFactory> */
    use BelongsToClinic, HasFactory, Notifiable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'consent_given_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<Appointment, $this>
     */
    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    /**
     * @return HasMany<VisitNote, $this>
     */
    public function visitNotes(): HasMany
    {
        return $this->hasMany(VisitNote::class);
    }

    /**
     * The phone as people read it (+91 98765 43210); stored in E.164 for matching.
     *
     * @return Attribute<string, never>
     */
    protected function displayPhone(): Attribute
    {
        return Attribute::get(fn (): string => PhoneNumber::format((string) $this->phone));
    }

    /**
     * Phone number for the WhatsApp notification channel.
     */
    public function routeNotificationForWhatsApp(): string
    {
        return $this->phone;
    }
}
