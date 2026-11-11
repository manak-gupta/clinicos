<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Enums\Role;
use App\Models\Clinic;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_valid_credentials_sign_in_to_the_dashboard(): void
    {
        $user = User::factory()->admin()->create(['email' => 'admin@clinic.example']);

        $response = $this->post(route('login'), ['email' => 'admin@clinic.example', 'password' => 'password']);

        $response->assertRedirectToRoute('app.dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_shows_a_generic_error(): void
    {
        User::factory()->create(['email' => 'admin@clinic.example']);

        $response = $this->from(route('login'))->post(route('login'), ['email' => 'admin@clinic.example', 'password' => 'wrong']);

        $response->assertRedirectToRoute('login');
        $response->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        $this->assertGuest();
    }

    public function test_locks_out_after_five_failed_attempts_in_a_minute(): void
    {
        User::factory()->create(['email' => 'admin@clinic.example']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login'), ['email' => 'admin@clinic.example', 'password' => 'wrong']);
        }
        $response = $this->post(route('login'), ['email' => 'admin@clinic.example', 'password' => 'password']);

        $response->assertTooManyRequests();
        $this->assertGuest();
    }

    /**
     * @return array<string, array{0: Role}>
     */
    public static function roles(): array
    {
        return array_combine(
            array_map(fn (Role $role): string => $role->value, Role::cases()),
            array_map(fn (Role $role): array => [$role], Role::cases()),
        );
    }

    #[DataProvider('roles')]
    public function test_demo_mode_signs_in_as_the_chosen_role_of_the_demo_clinic(Role $role): void
    {
        config(['clinicos.demo' => true]);
        $demoClinic = Clinic::factory()->create(['slug' => 'sunrise-dental']);
        $user = User::factory()->for($demoClinic)->withRole($role)->create();
        User::factory()->withRole($role)->create();

        $response = $this->post(route('login.demo'), ['role' => $role->value]);

        $response->assertRedirectToRoute('app.dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_demo_login_does_not_exist_outside_demo_mode(): void
    {
        config(['clinicos.demo' => false]);
        User::factory()->for(Clinic::factory()->create(['slug' => 'sunrise-dental']))->admin()->create();

        $response = $this->post(route('login.demo'), ['role' => 'admin']);

        $response->assertNotFound();
        $this->assertGuest();
    }

    public function test_sign_out_ends_the_session(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $response->assertRedirect();
        $this->assertGuest();
    }
}
