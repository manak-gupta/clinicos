<?php

namespace App\Support;

/**
 * Normalises Indian mobile numbers to E.164 (+919876543210).
 *
 * Patients type the same number in many ways ("98765 43210", "+91-98765-43210", "098765 43210").
 * Returning patients are matched by phone, so without one canonical form the same person would
 * get a new record on every booking.
 */
final class PhoneNumber
{
    public const string DEFAULT_COUNTRY_CODE = '91';

    public static function normalize(string $phone): string
    {
        $hasPlus = str_starts_with(trim($phone), '+');
        $digits = preg_replace('/\D/', '', $phone);

        return match (true) {
            $hasPlus => '+'.$digits,
            strlen($digits) === 10 => '+'.self::DEFAULT_COUNTRY_CODE.$digits,
            strlen($digits) === 11 && str_starts_with($digits, '0') => '+'.self::DEFAULT_COUNTRY_CODE.substr($digits, 1),
            strlen($digits) === 12 && str_starts_with($digits, self::DEFAULT_COUNTRY_CODE) => '+'.$digits,
            default => '+'.$digits,
        };
    }

    /**
     * Readable form for staff and patients: +91 98765 43210. Other numbers are shown as stored.
     */
    public static function format(string $e164): string
    {
        if (preg_match('/^\+91(\d{5})(\d{5})$/', $e164, $parts) === 1) {
            return "+91 {$parts[1]} {$parts[2]}";
        }

        return $e164;
    }
}
