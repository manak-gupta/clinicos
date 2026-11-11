<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\VisitNote;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VisitNote>
 */
class VisitNoteFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory()->completed(),
            'clinic_id' => fn (array $a) => Appointment::find($a['appointment_id'])->clinic_id,
            'patient_id' => fn (array $a) => Appointment::find($a['appointment_id'])->patient_id,
            'doctor_id' => fn (array $a) => Appointment::find($a['appointment_id'])->doctor_id,
            'notes' => 'Mild gingivitis around lower molars. Advised improved flossing.',
            'diagnosis' => 'Gingivitis',
            'prescription' => 'Chlorhexidine mouthwash 0.12%, twice daily for 7 days',
        ];
    }
}
