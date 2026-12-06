<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

/**
 * For the user model: shortcuts to PasswordHistory.
 */
trait HasPasswordHistory
{
    /** Saves the current hash. Call it before the new password is stored. */
    public function rememberPassword(): void
    {
        app(PasswordHistory::class)->remember($this);
    }

    /**
     * The current hash, then the saved ones, newest first.
     *
     * @return list<string>
     */
    public function passwordHistoryHashes(): array
    {
        return app(PasswordHistory::class)->hashesFor($this);
    }
}
