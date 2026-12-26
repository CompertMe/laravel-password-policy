<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

/**
 * Implemented by the user model so PasswordPolicyRule::forUser() can read the
 * words a password must not be built from: name, email, company and so on.
 */
interface HasPasswordPolicyWords
{
    /** @return list<string|\Stringable> */
    public function passwordPolicyWords(): array;
}
