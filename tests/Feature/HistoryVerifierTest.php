<?php

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Support\Facades\Hash;

const REUSED = 'quiet-harbor-lantern-91';

/**
 * A 'legacy' driver: "legacy:<password>" matches; the hash "false" returns
 * false, "runtime" throws RuntimeException and "logic" throws LogicException.
 */
function legacyDriver(): void
{
    Hash::extend('legacy', fn () => new class implements Hasher
    {
        public function info($hashedValue): array
        {
            return [];
        }

        public function make($value, array $options = []): string
        {
            return "legacy:{$value}";
        }

        public function check($value, $hashedValue, array $options = []): bool
        {
            return match ($hashedValue) {
                'false' => false,
                'runtime' => throw new RuntimeException('Not a legacy hash.'),
                'logic' => throw new LogicException('Hasher broken.'),
                default => $hashedValue === "legacy:{$value}",
            };
        }

        public function needsRehash($hashedValue, array $options = []): bool
        {
            return false;
        }
    });

    config(['hashing.driver' => 'legacy']);
}

it('finds a reused password with the core\'s verifier under bcrypt (T002-AC9)', function (int $position) {
    config(['hashing.driver' => 'bcrypt']);
    $hashes = [Hash::make('another-password-1'), Hash::make('another-password-2')];
    $hashes[$position] = Hash::make(REUSED);

    expect(messagesFor(REUSED, PasswordPolicyRule::for([], $hashes)))->toBe([sentence('recently_used')]);
})->with(['current hash' => [0], 'saved row' => [1]]);

it('keeps the core\'s verifier under bcrypt, which matches an Argon2id row (T002-AC9)', function () {
    config(['hashing.driver' => 'bcrypt', 'hashing.bcrypt.verify' => true]);

    // Laravel's bcrypt hasher refuses this hash; the core's verifier matches it.
    expect(messagesFor(REUSED, PasswordPolicyRule::for([], [password_hash(REUSED, PASSWORD_ARGON2ID)])))
        ->toBe([sentence('recently_used')]);
});

it('finds a reused password with the Laravel hasher for a custom driver (T002-AC9)', function (string $key, mixed $value) {
    legacyDriver();
    config([$key => $value]);

    expect(messagesFor(REUSED, PasswordPolicyRule::for([], ['legacy:another', 'legacy:'.REUSED])))
        ->toBe([sentence('recently_used')]);
})->with([
    'hash_algorithm' => ['password-policy.hash_algorithm', 'bcrypt'],
    'max_bytes' => ['password-policy.max_bytes', 100],
]);

it('counts a hash the hasher refuses as no match (T002-AC10)', function () {
    legacyDriver();
    config(['password-policy.hash_algorithm' => 'bcrypt']);

    expect(messagesFor(REUSED, PasswordPolicyRule::for([], ['false', 'runtime', 'legacy:'.REUSED])))
        ->toBe([sentence('recently_used')]);
});

it('lets any other hasher exception reach the app (T002-AC10)', function () {
    legacyDriver();
    config(['password-policy.hash_algorithm' => 'bcrypt']);

    messagesFor(REUSED, PasswordPolicyRule::for([], ['logic']));
})->throws(LogicException::class, 'Hasher broken.');
