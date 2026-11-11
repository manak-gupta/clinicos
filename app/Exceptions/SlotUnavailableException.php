<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The requested slot is no longer free (taken, outside working hours, or in the past).
 */
class SlotUnavailableException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Sorry, that time was just taken. Please choose another slot.');
    }
}
