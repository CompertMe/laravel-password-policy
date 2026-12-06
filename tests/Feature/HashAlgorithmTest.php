<?php

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use Illuminate\Hashing\BcryptHasher;
use Illuminate\Support\Facades\Hash;

/** A password of this many bytes that breaks no other rule. */
function bytes(int $length): string
{
    return substr(str_repeat('quiet-harbor-lantern-91-copper-meadow-whistle-42-violet-canyon-drift-7xq', 2), 0, $length);
}

function tooManyBytes(int $length): bool
{
    return in_array(sentence('too_many_bytes'), messagesFor(bytes($length), PasswordPolicyRule::for([], [])), true);
}

it('applies bcrypt\'s 72-byte limit from hashing.driver (T001-AC7)', function () {
    config(['hashing.driver' => 'bcrypt']);

    expect(tooManyBytes(72))->toBeFalse()
        ->and(tooManyBytes(73))->toBeTrue();
});

it('has no byte limit with argon2id (T001-AC7)', function () {
    config(['hashing.driver' => 'argon2id']);

    expect(tooManyBytes(73))->toBeFalse();
});

it('reads the driver again on each check (T001-AC7)', function () {
    config(['hashing.driver' => 'argon2id']);
    expect(tooManyBytes(73))->toBeFalse();

    config(['hashing.driver' => 'bcrypt']);
    expect(tooManyBytes(73))->toBeTrue();
});

it('names a driver it doesn\'t know (T001-AC8)', function () {
    Hash::extend('legacy', fn () => new BcryptHasher);
    config(['hashing.driver' => 'legacy']);

    messagesFor(bytes(20), PasswordPolicyRule::for([], []));
})->throws(InvalidConfiguration::class, "Laravel's hashing driver 'legacy'");

it('uses hash_algorithm over the driver (T001-AC8)', function () {
    config(['hashing.driver' => 'legacy', 'password-policy.hash_algorithm' => 'bcrypt']);

    expect(tooManyBytes(72))->toBeFalse()
        ->and(tooManyBytes(73))->toBeTrue();
});

it('uses max_bytes with any driver (T001-AC8)', function () {
    config(['hashing.driver' => 'legacy', 'password-policy.max_bytes' => 100]);

    expect(tooManyBytes(100))->toBeFalse()
        ->and(tooManyBytes(101))->toBeTrue();
});

it('uses max_bytes over hash_algorithm (T001-AC8)', function () {
    config(['password-policy.hash_algorithm' => 'bcrypt', 'password-policy.max_bytes' => 100]);

    expect(tooManyBytes(100))->toBeFalse()
        ->and(tooManyBytes(101))->toBeTrue();
});
