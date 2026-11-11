<?php

namespace Tests\Feature\Policies;

use App\Enums\Role;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PatientPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{0: Role, 1: bool}>
     */
    public static function clinicalAccessByRole(): array
    {
        return [
            'admin' => [Role::Admin, true],
            'doctor' => [Role::Doctor, true],
            'receptionist' => [Role::Receptionist, false],
        ];
    }

    #[DataProvider('clinicalAccessByRole')]
    public function test_only_clinical_roles_may_see_clinical_records(Role $role, bool $allowed): void
    {
        $patient = Patient::factory()->create();
        $user = User::factory()->for($patient->clinic)->withRole($role)->create();

        $this->assertTrue($user->can('view', $patient));
        $this->assertSame($allowed, $user->can('viewClinicalRecords', $patient));
    }

    public function test_forbids_every_access_to_another_clinics_patient(): void
    {
        $patient = Patient::factory()->create();
        $outsider = User::factory()->admin()->create();

        $this->assertFalse($outsider->can('view', $patient));
        $this->assertFalse($outsider->can('viewClinicalRecords', $patient));
        $this->assertFalse($outsider->can('update', $patient));
    }

    /**
     * @return array<string, array{0: Role, 1: bool}>
     */
    public static function patientEditingByRole(): array
    {
        return [
            'admin' => [Role::Admin, true],
            'receptionist' => [Role::Receptionist, true],
            'doctor' => [Role::Doctor, false],
        ];
    }

    #[DataProvider('patientEditingByRole')]
    public function test_front_desk_roles_edit_patient_details(Role $role, bool $allowed): void
    {
        $patient = Patient::factory()->create();
        $user = User::factory()->for($patient->clinic)->withRole($role)->create();

        $this->assertSame($allowed, $user->can('update', $patient));
    }
}
