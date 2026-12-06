<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy\Tests\Fixtures;

use CompertMe\LaravelPasswordPolicy\HasPasswordHistory;
use CompertMe\LaravelPasswordPolicy\HasPasswordPolicyWords;
use Illuminate\Foundation\Auth\User;

/** A user model with the history trait, on Laravel's users table. */
class HistoryUser extends User implements HasPasswordPolicyWords
{
    use HasPasswordHistory;

    protected $table = 'users';

    /** @return list<string> */
    public function passwordPolicyWords(): array
    {
        return [];
    }
}
