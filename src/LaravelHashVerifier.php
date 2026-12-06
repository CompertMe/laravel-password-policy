<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use CompertMe\PasswordPolicy\HashVerifier;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use SensitiveParameter;

/**
 * Checks history hashes with the app's hasher, for drivers the core's own
 * verifier doesn't know.
 *
 * @internal
 */
final class LaravelHashVerifier implements HashVerifier
{
    public function verify(#[SensitiveParameter] string $password, string $hash): bool
    {
        try {
            return Hash::check($password, $hash);
        } catch (RuntimeException) {
            // The hasher refused this hash (for example another algorithm's): no match.
            return false;
        }
    }
}
