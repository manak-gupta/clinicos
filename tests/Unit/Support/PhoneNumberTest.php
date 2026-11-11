<?php

namespace Tests\Unit\Support;

use App\Support\PhoneNumber;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PhoneNumberTest extends TestCase
{
    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function equivalentIndianNumbers(): array
    {
        return [
            'ten digits' => ['9876543210', '+919876543210'],
            'ten digits with spaces' => ['98765 43210', '+919876543210'],
            'leading zero' => ['098765 43210', '+919876543210'],
            'country code without plus' => ['91 98765 43210', '+919876543210'],
            'international with dashes' => ['+91-98765-43210', '+919876543210'],
            'international with spaces' => [' +91 98765 43210 ', '+919876543210'],
        ];
    }

    #[DataProvider('equivalentIndianNumbers')]
    public function test_normalizes_common_indian_formats_to_e164(string $input, string $expected): void
    {
        $this->assertSame($expected, PhoneNumber::normalize($input));
    }

    public function test_formats_indian_mobile_numbers_for_reading(): void
    {
        $this->assertSame('+91 98765 43210', PhoneNumber::format('+919876543210'));
    }

    public function test_shows_other_numbers_as_stored(): void
    {
        $this->assertSame('+447700900123', PhoneNumber::format('+447700900123'));
    }

    public function test_keeps_foreign_numbers_entered_with_their_country_code(): void
    {
        $this->assertSame('+447700900123', PhoneNumber::normalize('+44 7700 900123'));
    }
}
