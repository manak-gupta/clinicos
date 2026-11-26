<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Models\VisitNote;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class PatientControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * A patient with one completed visit and its note.
     */
    private function patientWithNote(): Patient
    {
        $appointment = Appointment::factory()->completed()->create();
        VisitNote::factory()->for($appointment)->create(['diagnosis' => 'Dental caries (26)']);

        return $appointment->patient;
    }

    public function test_guest_is_redirected_to_sign_in(): void
    {
        $patient = Patient::factory()->create();

        $this->get(route('app.patients.show', $patient))->assertRedirectToRoute('login');
    }

    public function test_another_clinics_patient_returns_404(): void
    {
        $patient = Patient::factory()->create();
        $outsider = User::factory()->admin()->create();

        $this->actingAs($outsider)->get(route('app.patients.show', $patient))->assertNotFound();
    }

    public function test_patient_list_shows_only_this_clinics_patients(): void
    {
        $mine = Patient::factory()->create(['name' => 'Asha Verma']);
        Patient::factory()->create(['name' => 'Someone Elsewhere']);
        $receptionist = User::factory()->for($mine->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.patients.index'));

        $response->assertOk();
        $response->assertSee('Asha Verma');
        $response->assertDontSee('Someone Elsewhere');
    }

    public function test_receptionist_sees_contact_details_but_not_clinical_notes(): void
    {
        $patient = $this->patientWithNote();
        $receptionist = User::factory()->for($patient->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.patients.show', $patient));

        $response->assertOk();
        $response->assertSee($patient->display_phone);
        $response->assertDontSee('Dental caries (26)');
        $response->assertSee('Clinical notes are visible only to doctors and clinic admins.');
        $this->assertDatabaseCount('access_logs', 0);
    }

    public function test_doctor_sees_clinical_notes_and_the_access_is_logged(): void
    {
        $patient = $this->patientWithNote();
        $doctor = User::factory()->for($patient->clinic)->doctor()->create();

        $response = $this->actingAs($doctor)->get(route('app.patients.show', $patient));

        $response->assertOk();
        $response->assertSee('Dental caries (26)');
        $this->assertDatabaseHas('access_logs', [
            'clinic_id' => $patient->clinic_id,
            'user_id' => $doctor->id,
            'action' => 'viewed_clinical_record',
            'subject_type' => Patient::class,
            'subject_id' => $patient->id,
        ]);
    }

    public function test_escapes_patient_supplied_text(): void
    {
        $patient = Patient::factory()->create(['name' => '<img src=x onerror=alert(1)>']);
        $admin = User::factory()->for($patient->clinic)->admin()->create();

        $response = $this->actingAs($admin)->get(route('app.patients.show', $patient));

        $response->assertOk();
        $response->assertDontSee('<img src=x onerror=alert(1)>', false);
        $response->assertSee('&lt;img src=x onerror=alert(1)&gt;', false);
    }

    public function test_finds_a_patient_by_phone_typed_with_spaces(): void
    {
        $patient = Patient::factory()->create(['name' => 'Asha Verma', 'phone' => '+919876543210']);
        $receptionist = User::factory()->for($patient->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.patients.index', ['q' => '98765 43210']));

        $response->assertOk();
        $response->assertSee('Asha Verma');
    }

    public function test_search_ignores_letter_case(): void
    {
        $patient = Patient::factory()->create(['name' => 'Asha Verma']);
        $receptionist = User::factory()->for($patient->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.patients.index', ['q' => 'asha']));

        $response->assertOk();
        $response->assertSee('Asha Verma');
    }

    public function test_search_treats_sql_wildcards_as_plain_text(): void
    {
        $patient = Patient::factory()->create(['name' => 'Asha Verma']);
        $receptionist = User::factory()->for($patient->clinic)->receptionist()->create();

        $response = $this->actingAs($receptionist)->get(route('app.patients.index', ['q' => '%']));

        $response->assertOk();
        $response->assertDontSee('Asha Verma');
    }
}
