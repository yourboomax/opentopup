<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests check Inertia responses, not built assets, so they run
        // without "npm run build".
        $this->withoutVite();

        // A test that reaches a real gateway or supplier would pass or fail
        // with the network, so every request has to be faked.
        Http::preventStrayRequests();
    }
}
