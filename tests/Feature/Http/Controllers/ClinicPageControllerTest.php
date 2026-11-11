<?php

namespace Tests\Feature\Http\Controllers;

use App\Models\Clinic;
use App\Models\Doctor;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ClinicPageControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_renders_the_clinic_site_with_its_active_doctors_only(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'Sunrise Dental Clinic']);
        Doctor::factory()->for($clinic)->withStandardHours()->create(['name' => 'Dr. Simran Kaur']);
        Doctor::factory()->for($clinic)->inactive()->create(['name' => 'Dr. Retired Person']);
        Doctor::factory()->create(['name' => 'Dr. Other Clinic']);

        $response = $this->get(route('clinic.show', $clinic));

        $response->assertOk();
        $response->assertSee('Sunrise Dental Clinic');
        $response->assertSee('Dr. Simran Kaur');
        $response->assertDontSee('Dr. Retired Person');
        $response->assertDontSee('Dr. Other Clinic');
        $response->assertSee('10:00-14:00, 17:00-20:00');
    }

    public function test_publishes_schema_org_structured_data_for_the_clinic(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'Sunrise Dental Clinic', 'specialty_type' => 'Dentist']);
        Doctor::factory()->for($clinic)->withStandardHours()->create();

        $response = $this->get(route('clinic.show', $clinic));

        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $response->getContent(), $match);
        $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame('Dentist', $data['@type']);
        $this->assertSame('Sunrise Dental Clinic', $data['name']);
        $this->assertSame('Monday', $data['openingHoursSpecification'][0]['dayOfWeek']);
    }

    public function test_clinic_name_cannot_break_out_of_the_structured_data_script(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'Evil</script><script>alert(1)</script>']);

        $response = $this->get(route('clinic.show', $clinic));

        $response->assertOk();
        $response->assertDontSee('</script><script>alert(1)', false);
        $response->assertSee('Evil&lt;/script&gt;', false);
    }

    public function test_unknown_clinic_returns_404(): void
    {
        $this->get('/c/no-such-clinic')->assertNotFound();
    }
}
