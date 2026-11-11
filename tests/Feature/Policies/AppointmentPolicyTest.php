<?php

namespace Tests\Feature\Policies;

use App\Enums\AppointmentStatus;
use App\Enums\Role;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AppointmentPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    private const string NOW = '2026-11-16 11:00';

    /**
     * A booked appointment that started 20 minutes ago, with its treating doctor's login.
     *
     * @return array{0: Appointment, 1: User}
     */
    private function startedAppointmentWithDoctor(): array
    {
        $this->travelTo(CarbonImmutable::parse(self::NOW, 'Asia/Kolkata'));
        $doctorUser = User::factory()->withDoctorProfile()->create();
        $appointment = Appointment::factory()
            ->for($doctorUser->clinic)
            ->for($doctorUser->doctor)
            ->startingAt(now()->subMinutes(20))
            ->create();

        return [$appointment, $doctorUser];
    }

    /**
     * @return array<string, array{0: Role, 1: AppointmentStatus, 2: bool}>
     */
    public static function statusChangesByRole(): array
    {
        return [
            'admin confirms' => [Role::Admin, AppointmentStatus::Confirmed, true],
            'admin cancels' => [Role::Admin, AppointmentStatus::Cancelled, true],
            'admin completes' => [Role::Admin, AppointmentStatus::Completed, true],
            'receptionist confirms' => [Role::Receptionist, AppointmentStatus::Confirmed, true],
            'receptionist cancels' => [Role::Receptionist, AppointmentStatus::Cancelled, true],
            'receptionist marks no-show' => [Role::Receptionist, AppointmentStatus::NoShow, true],
            'treating doctor completes' => [Role::Doctor, AppointmentStatus::Completed, true],
            'treating doctor marks no-show' => [Role::Doctor, AppointmentStatus::NoShow, true],
            'treating doctor confirms' => [Role::Doctor, AppointmentStatus::Confirmed, false],
            'treating doctor cancels' => [Role::Doctor, AppointmentStatus::Cancelled, false],
        ];
    }

    #[DataProvider('statusChangesByRole')]
    public function test_status_changes_follow_the_role_matrix(Role $role, AppointmentStatus $to, bool $allowed): void
    {
        [$appointment, $doctorUser] = $this->startedAppointmentWithDoctor();
        $user = $role === Role::Doctor ? $doctorUser : User::factory()->for($appointment->clinic)->withRole($role)->create();

        $this->assertSame($allowed, $user->can('updateStatus', [$appointment, $to]));
    }

    public function test_forbids_staff_of_another_clinic(): void
    {
        [$appointment] = $this->startedAppointmentWithDoctor();
        $outsider = User::factory()->admin()->create();

        $this->assertFalse($outsider->can('updateStatus', [$appointment, AppointmentStatus::Cancelled]));
    }

    public function test_forbids_a_doctor_from_closing_another_doctors_appointment(): void
    {
        [$appointment] = $this->startedAppointmentWithDoctor();
        $colleague = User::factory()->for($appointment->clinic)->withDoctorProfile()->create();

        $this->assertFalse($colleague->can('updateStatus', [$appointment, AppointmentStatus::Completed]));
    }

    public function test_forbids_completing_or_missing_a_visit_that_has_not_started(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::NOW, 'Asia/Kolkata'));
        $appointment = Appointment::factory()->startingAt(now()->addHour())->create();
        $receptionist = User::factory()->for($appointment->clinic)->receptionist()->create();

        $this->assertFalse($receptionist->can('updateStatus', [$appointment, AppointmentStatus::Completed]));
        $this->assertFalse($receptionist->can('updateStatus', [$appointment, AppointmentStatus::NoShow]));
        $this->assertTrue($receptionist->can('updateStatus', [$appointment, AppointmentStatus::Cancelled]));
    }

    public function test_forbids_reopening_a_cancelled_appointment(): void
    {
        [$appointment] = $this->startedAppointmentWithDoctor();
        $appointment->cancel();
        $admin = User::factory()->for($appointment->clinic)->admin()->create();

        $this->assertFalse($admin->can('updateStatus', [$appointment, AppointmentStatus::Confirmed]));
    }

    public function test_only_the_treating_doctor_writes_the_visit_note(): void
    {
        [$appointment, $doctorUser] = $this->startedAppointmentWithDoctor();
        $colleague = User::factory()->for($appointment->clinic)->withDoctorProfile()->create();
        $admin = User::factory()->for($appointment->clinic)->admin()->create();

        $this->assertTrue($doctorUser->can('writeVisitNote', $appointment));
        $this->assertFalse($colleague->can('writeVisitNote', $appointment));
        $this->assertFalse($admin->can('writeVisitNote', $appointment));
    }

    public function test_forbids_a_visit_note_for_a_cancelled_or_future_appointment(): void
    {
        [$appointment, $doctorUser] = $this->startedAppointmentWithDoctor();
        $future = Appointment::factory()->for($appointment->clinic)->for($doctorUser->doctor)->startingAt(now()->addDay())->create();
        $appointment->cancel();

        $this->assertFalse($doctorUser->can('writeVisitNote', $appointment));
        $this->assertFalse($doctorUser->can('writeVisitNote', $future));
    }
}
