<?php

namespace App\Enums;

enum AppointmentStatus: string
{
    case Booked = 'booked';
    case Confirmed = 'confirmed';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case NoShow = 'no_show';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::Confirmed => 'Confirmed',
            self::Completed => 'Completed',
            self::Cancelled => 'Cancelled',
            self::NoShow => 'No-show',
        };
    }

    /**
     * Upcoming appointments that still occupy the slot and should get reminders.
     */
    public function isActive(): bool
    {
        return $this === self::Booked || $this === self::Confirmed;
    }

    /**
     * The allowed lifecycle moves. Completed and Cancelled are final: re-opening a cancelled
     * appointment could clash with a newer booking for the same slot.
     * A no-show can still become Completed (the patient arrived late).
     */
    public function canTransitionTo(self $to): bool
    {
        return in_array($to, match ($this) {
            self::Booked => [self::Confirmed, self::Completed, self::NoShow, self::Cancelled],
            self::Confirmed => [self::Completed, self::NoShow, self::Cancelled],
            self::NoShow => [self::Completed],
            self::Completed, self::Cancelled => [],
        }, true);
    }

    /**
     * @return list<self>
     */
    public static function active(): array
    {
        return [self::Booked, self::Confirmed];
    }
}
