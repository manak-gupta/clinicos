<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach the network (e.g. Twilio) or really sleep.
        Http::preventStrayRequests();
        Sleep::fake(syncWithCarbon: true);
        $this->withoutVite();
    }
}
