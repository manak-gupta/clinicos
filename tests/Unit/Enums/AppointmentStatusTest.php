<?php

namespace Tests\Unit\Enums;

use App\Enums\AppointmentStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class AppointmentStatusTest extends TestCase
{
    /**
     * Every from/to pair, with whether the move is allowed.
     *
     * @return array<string, array{0: AppointmentStatus, 1: AppointmentStatus, 2: bool}>
     */
    public static function transitions(): array
    {
        $allowed = [
            'booked' => ['confirmed', 'completed', 'no_show', 'cancelled'],
            'confirmed' => ['completed', 'no_show', 'cancelled'],
            'no_show' => ['completed'],
            'completed' => [],
            'cancelled' => [],
        ];

        $cases = [];
        foreach (AppointmentStatus::cases() as $from) {
            foreach (AppointmentStatus::cases() as $to) {
                $cases["{$from->value} to {$to->value}"] = [$from, $to, in_array($to->value, $allowed[$from->value], true)];
            }
        }

        return $cases;
    }

    #[DataProvider('transitions')]
    public function test_allows_only_the_defined_lifecycle_moves(AppointmentStatus $from, AppointmentStatus $to, bool $expected): void
    {
        $this->assertSame($expected, $from->canTransitionTo($to));
    }

    public function test_only_booked_and_confirmed_appointments_hold_their_slot(): void
    {
        $active = array_values(array_filter(AppointmentStatus::cases(), fn (AppointmentStatus $s): bool => $s->isActive()));

        $this->assertSame([AppointmentStatus::Booked, AppointmentStatus::Confirmed], $active);
    }
}
