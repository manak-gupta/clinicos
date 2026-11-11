<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Models\VisitNote;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class VisitNoteControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array{0: Appointment, 1: User}
     */
    private function startedVisit(): array
    {
        $doctorUser = User::factory()->withDoctorProfile()->create();
        $appointment = Appointment::factory()
            ->for($doctorUser->clinic)
            ->for($doctorUser->doctor)
            ->startingAt(now()->subMinutes(10))
            ->create(['status' => AppointmentStatus::Confirmed]);

        return [$appointment, $doctorUser];
    }

    public function test_treating_doctor_saves_a_note_and_completes_the_visit(): void
    {
        [$appointment, $doctorUser] = $this->startedVisit();

        $response = $this->actingAs($doctorUser)->put(route('app.visit-notes.update', $appointment), [
            'notes' => 'Composite restoration on 26.',
            'diagnosis' => 'Dental caries (26)',
            'prescription' => 'Sensodyne toothpaste',
        ]);

        $response->assertRedirectToRoute('app.patients.show', $appointment->patient_id);
        $response->assertSessionHas('status', 'Visit note saved.');
        $note = VisitNote::query()->sole();
        $this->assertSame('Dental caries (26)', $note->diagnosis);
        $this->assertSame($appointment->id, $note->appointment_id);
        $this->assertSame($appointment->patient_id, $note->patient_id);
        $this->assertSame(AppointmentStatus::Completed, $appointment->fresh()->status);
    }

    public function test_saving_again_updates_the_same_note(): void
    {
        [$appointment, $doctorUser] = $this->startedVisit();
        VisitNote::factory()->for($appointment)->create(['notes' => 'First draft']);

        $this->actingAs($doctorUser)->put(route('app.visit-notes.update', $appointment), ['notes' => 'Final note']);

        $this->assertSame('Final note', VisitNote::query()->sole()->notes);
    }

    public function test_requires_the_note_text(): void
    {
        [$appointment, $doctorUser] = $this->startedVisit();

        $response = $this->actingAs($doctorUser)->put(route('app.visit-notes.update', $appointment), ['notes' => '']);

        $response->assertSessionHasErrors(['notes' => 'The notes field is required.']);
        $this->assertDatabaseCount('visit_notes', 0);
        $this->assertSame(AppointmentStatus::Confirmed, $appointment->fresh()->status);
    }

    public function test_receptionist_cannot_open_the_note_form(): void
    {
        [$appointment] = $this->startedVisit();
        $receptionist = User::factory()->for($appointment->clinic)->receptionist()->create();

        $this->actingAs($receptionist)->get(route('app.visit-notes.edit', $appointment))->assertForbidden();
    }
}
