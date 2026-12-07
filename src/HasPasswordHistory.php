<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Illuminate\Database\Eloquent\Model;

/**
 * For the user model: shortcuts to PasswordHistory.
 */
trait HasPasswordHistory
{
    /**
     * Deletes the user's saved hashes with the user. A soft delete keeps them until the
     * user is deleted for good (P004-R2). A query delete (User::where(...)->delete())
     * fires no model event, so it leaves the rows behind.
     */
    public static function bootHasPasswordHistory(): void
    {
        static::deleted(function (Model $user): void {
            if (method_exists($user, 'isForceDeleting') && ! $user->isForceDeleting()) {
                return;
            }

            app(PasswordHistory::class)->forget($user);
        });
    }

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
