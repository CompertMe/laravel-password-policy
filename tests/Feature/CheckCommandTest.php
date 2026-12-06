<?php

use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\Rules\Password;

const COMPOSITION_WARNING = "asks for composition rules";
const PRODUCTION_LINE = 'empty in this environment';

afterEach(function () {
    Password::$defaultCallback = null;
});

it('prints the diagnostics and loads the blocklists (T003-AC9)', function () {
    config(['hashing.driver' => 'bcrypt']);

    $this->artisan('password-policy:check')
        ->expectsOutputToContain('Every blocklist loaded.')
        ->expectsOutputToContain('[byte_limit_below_nist_maximum]')
        ->doesntExpectOutputToContain('[max_length_below_nist]')
        ->assertExitCode(0);
});

it('exits 0 with an Error diagnostic (T003-AC9)', function () {
    config(['password-policy.max_length' => 32]);

    $this->artisan('password-policy:check')
        ->expectsOutputToContain('[max_length_below_nist]')
        ->assertExitCode(0);
});

it('exits 1 naming per_minute when the live check is on with a wrong one', function () {
    config(['password-policy.live_check' => ['enabled' => true, 'per_minute' => 0]]);

    $this->artisan('password-policy:check')
        ->expectsOutputToContain('password-policy.live_check.per_minute')
        ->assertExitCode(1);
});

it('ignores per_minute while the live check is off', function () {
    config(['password-policy.live_check' => ['enabled' => false, 'per_minute' => 0]]);

    $this->artisan('password-policy:check')->assertExitCode(0);
});

it('never calls the breach API (T003-Q5 item 8)', function () {
    fakeRange(rangeAnswer('any-password', 1));

    $this->artisan('password-policy:check')->assertExitCode(0)->run();

    Http::assertNothingSent();
});

it('exits 1 on a configuration error (T003-AC10)', function (Closure $setUp, string $message) {
    $file = $setUp();

    try {
        $this->artisan('password-policy:check')
            ->expectsOutputToContain($message)
            ->assertExitCode(1)
            ->run();
    } finally {
        if (is_string($file)) {
            unlink($file);
        }
    }
})->with([
    'blank blocklist file' => [function () {
        $file = tempnam(sys_get_temp_dir(), 'blocklist');
        file_put_contents($file, "\n\n");
        config(['password-policy.blocklists.files' => [$file]]);

        return $file;
    }, 'Blocklist'],
    'unknown key' => [fn () => config(['password-policy.min_lenght' => 20]), 'min_lenght'],
    'unknown driver' => [function () {
        Hash::extend('legacy', fn () => new BcryptHasher);
        config(['hashing.driver' => 'legacy']);
    }, "hashing driver 'legacy'"],
]);

it('warns about composition rules in Laravel\'s default rule (T003-AC11)', function () {
    Password::defaults(fn () => Password::min(12)->mixedCase()->symbols());

    $this->artisan('password-policy:check')
        ->expectsOutputToContain('composition rules: mixedCase, symbols.')
        ->assertExitCode(0);
});

it('says composition rules are checked only in production when the default rule is empty here (T003-AC12)', function () {
    Password::defaults(fn () => null);

    $this->artisan('password-policy:check')
        ->expectsOutputToContain(PRODUCTION_LINE)
        ->doesntExpectOutputToContain(COMPOSITION_WARNING)
        ->assertExitCode(0);
});

it('prints no composition line without one (T003-AC12)', function (?Closure $setUp) {
    $setUp?->__invoke();

    $this->artisan('password-policy:check')
        ->doesntExpectOutputToContain(PRODUCTION_LINE)
        ->doesntExpectOutputToContain(COMPOSITION_WARNING)
        ->assertExitCode(0);
})->with([
    'no default rule' => [null],
    'length and breach only' => [fn () => Password::defaults(fn () => Password::min(12)->uncompromised())],
    'another kind of rule (T003-Q7)' => [fn () => Password::defaults(fn () => new Illuminate\Validation\Rules\Email)],
]);
