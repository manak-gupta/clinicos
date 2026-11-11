<?php

namespace Tests\Feature\Services;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Services\SlotFinder;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class SlotFinderTest extends TestCase
{
    use LazilyRefreshDatabase;

    /** Monday 16 November 2026 in the clinic's timezone. */
    private const string MONDAY = '2026-11-16';

    private function slotTimes(Collection $slots): array
    {
        return $slots->map(fn (CarbonImmutable $slot): string => $slot->format('H:i'))->all();
    }

    private function monday(): CarbonImmutable
    {
        return CarbonImmutable::parse(self::MONDAY, 'Asia/Kolkata');
    }

    public function test_returns_every_slot_of_the_working_day_in_clinic_time(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 08:00', 'Asia/Kolkata'));
        $doctor = Doctor::factory()->withStandardHours()->create(['slot_minutes' => 20]);

        $slots = app(SlotFinder::class)->forDay($doctor, $this->monday());

        $this->assertSame([
            '10:00', '10:20', '10:40', '11:00', '11:20', '11:40', '12:00', '12:20', '12:40', '13:00', '13:20', '13:40',
            '17:00', '17:20', '17:40', '18:00', '18:20', '18:40', '19:00', '19:20', '19:40',
        ], $this->slotTimes($slots));
        $this->assertSame('Asia/Kolkata', $slots->first()->tzName);
    }

    public function test_leaves_out_slots_taken_by_an_active_appointment(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 08:00', 'Asia/Kolkata'));
        $doctor = Doctor::factory()->withStandardHours()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->startingAt(CarbonImmutable::parse(self::MONDAY.' 10:20', 'Asia/Kolkata'))->create();

        $slots = app(SlotFinder::class)->forDay($doctor, $this->monday());

        $this->assertNotContains('10:20', $this->slotTimes($slots));
        $this->assertContains('10:40', $this->slotTimes($slots));
    }

    public function test_offers_the_slot_again_after_its_appointment_is_cancelled(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 08:00', 'Asia/Kolkata'));
        $doctor = Doctor::factory()->withStandardHours()->create();
        Appointment::factory()->for($doctor->clinic)->for($doctor)->cancelled()->startingAt(CarbonImmutable::parse(self::MONDAY.' 10:20', 'Asia/Kolkata'))->create();

        $slots = app(SlotFinder::class)->forDay($doctor, $this->monday());

        $this->assertContains('10:20', $this->slotTimes($slots));
    }

    public function test_does_not_offer_slots_starting_within_the_next_hour(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 10:30', 'Asia/Kolkata'));
        $doctor = Doctor::factory()->withStandardHours()->create();

        $slots = app(SlotFinder::class)->forDay($doctor, $this->monday());

        $this->assertSame('11:40', $slots->first()->format('H:i'));
    }

    public function test_returns_no_slots_on_a_day_off(): void
    {
        $this->travelTo(CarbonImmutable::parse(self::MONDAY.' 08:00', 'Asia/Kolkata'));
        $doctor = Doctor::factory()->withStandardHours()->create();

        $slots = app(SlotFinder::class)->forDay($doctor, $this->monday()->subDay());

        $this->assertTrue($slots->isEmpty());
    }
}
