<?php

namespace App\Support;

use App\Models\Clinic;

/**
 * The tenant for the current request. Set by the IdentifyClinic middleware (from the logged-in
 * user, or from the clinic slug on public pages) and read by the BelongsToClinic global scope.
 *
 * Registered as a scoped binding, so it resets between requests and queued jobs.
 */
class CurrentClinic
{
    private ?Clinic $clinic = null;

    public function set(Clinic $clinic): void
    {
        $this->clinic = $clinic;
    }

    public function get(): ?Clinic
    {
        return $this->clinic;
    }

    public function id(): ?int
    {
        return $this->clinic?->id;
    }

    public function has(): bool
    {
        return $this->clinic !== null;
    }

    public function forget(): void
    {
        $this->clinic = null;
    }
}
