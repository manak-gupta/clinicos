<?php

namespace App\Models\Concerns;

use Carbon\CarbonImmutable;
use DateTimeInterface;

/**
 * Converts any date to the app timezone (UTC) before it is written to the database.
 *
 * Eloquent formats a Carbon instance as-is, so an IST time (10:00 +05:30) would be stored as
 * "10:00" and read back as 10:00 UTC, five and a half hours late, with no error.
 * With this trait, code can pass times in the clinic's timezone and still store the right instant.
 */
trait StoresDatesInUtc
{
    /**
     * @param  mixed  $value
     */
    public function fromDateTime($value): ?string
    {
        if ($value instanceof DateTimeInterface) {
            $value = CarbonImmutable::instance($value)->setTimezone(config('app.timezone'));
        }

        return parent::fromDateTime($value);
    }
}
