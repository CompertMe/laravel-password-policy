<?php

namespace CompertMe\LaravelPasswordPolicy\Tests;

use CompertMe\LaravelPasswordPolicy\PasswordPolicyServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [PasswordPolicyServiceProvider::class];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // The published config has the breach check on: no test reaches the real API.
        fakeRange(rangeAnswer('no-password-matches-this-line', 0));
    }
}
