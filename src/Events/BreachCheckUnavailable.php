<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy\Events;

use CompertMe\PasswordPolicy\UnavailableReason;

/**
 * PasswordPolicyRule asked the breach check and got no usable result. Dispatched
 * whether on_unavailable lets the password through or refuses it. It holds
 * nothing about the password or the user.
 */
final class BreachCheckUnavailable
{
    public function __construct(public readonly UnavailableReason $reason) {}
}
