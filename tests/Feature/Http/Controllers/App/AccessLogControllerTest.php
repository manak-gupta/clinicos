<?php

namespace Tests\Feature\Http\Controllers\App;

use App\Enums\Role;
use App\Models\AccessLog;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AccessLogControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_admin_sees_who_viewed_which_patient_in_their_clinic_only(): void
    {
        $patient = Patient::factory()->create(['name' => 'Asha Verma']);
        $admin = User::factory()->for($patient->clinic)->admin()->create();
        $doctor = User::factory()->for($patient->clinic)->doctor()->create(['name' => 'Dr. Simran Kaur']);
        AccessLog::factory()->create([
            'clinic_id' => $patient->clinic_id,
            'user_id' => $doctor->id,
            'action' => 'viewed_clinical_record',
            'subject_type' => Patient::class,
            'subject_id' => $patient->id,
        ]);
        $elsewhere = Patient::factory()->create(['name' => 'Someone Elsewhere']);
        $otherViewer = User::factory()->for($elsewhere->clinic)->doctor()->create(['name' => 'Dr. Other Clinic Viewer']);
        AccessLog::factory()->for($otherViewer)->create(['subject_type' => Patient::class, 'subject_id' => $elsewhere->id]);

        $response = $this->actingAs($admin)->get(route('app.access-log'));

        $response->assertOk();
        $response->assertSee('Dr. Simran Kaur');
        $response->assertSee('Asha Verma');
        $response->assertDontSee('Dr. Other Clinic Viewer');
        $response->assertDontSee('Someone Elsewhere');
    }

    /**
     * @return array<string, array{0: Role}>
     */
    public static function nonAdminRoles(): array
    {
        return [
            'doctor' => [Role::Doctor],
            'receptionist' => [Role::Receptionist],
        ];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_forbids_roles_other_than_admin(Role $role): void
    {
        $user = User::factory()->withRole($role)->create();

        $this->actingAs($user)->get(route('app.access-log'))->assertForbidden();
    }
}
