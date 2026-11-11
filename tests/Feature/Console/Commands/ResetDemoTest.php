<?php

namespace Tests\Feature\Console\Commands;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ResetDemoTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_refuses_to_touch_data_outside_demo_mode(): void
    {
        config(['clinicos.demo' => false]);
        $patient = Patient::factory()->create();

        $this->artisan('clinicos:reset-demo')
            ->expectsOutputToContain('Refusing to reset')
            ->assertFailed();

        $this->assertModelExists($patient);
    }

    public function test_replaces_visitor_changes_with_fresh_demo_data(): void
    {
        config(['clinicos.demo' => true]);
        $visitorPatient = Patient::factory()->create(['name' => 'Visitor Test Booking']);

        $this->artisan('clinicos:reset-demo')->assertSuccessful();

        $this->assertModelMissing($visitorPatient);
        $this->assertSame(['citycare-physio', 'sunrise-dental'], Clinic::query()->orderBy('slug')->pluck('slug')->all());
    }
}
