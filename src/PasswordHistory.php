<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Saves the hash a password change replaces, and gives a user's hashes to
 * the history check.
 */
final class PasswordHistory
{
    private const TABLE = 'password_history';

    public function __construct(private readonly PolicyFactory $factory) {}

    /**
     * Saves the user's current hash. Call it before the new hash is stored.
     *
     * @throws LogicException when the user isn't saved yet
     */
    public function remember(Authenticatable&Model $user): void
    {
        if ($user->getKey() === null) {
            throw new LogicException(
                'PasswordHistory::remember() needs a saved user: call it before the new password is stored, '
                .'not before the user is created.'
            );
        }

        $keep = $this->factory->historyRowsToKeep();
        $hash = (string) $user->getAuthPassword();

        if ($keep === null || trim($hash) === '') {
            return;
        }

        $db = $user->getConnection();

        $db->transaction(function () use ($db, $user, $hash, $keep): void {
            // Two saves for one user run one after the other, so the second sees the first's row.
            $user->newQueryWithoutScopes()->whereKey($user->getKey())->lockForUpdate()->first();

            $rows = fn () => $db->table(self::TABLE)->where('user_id', $user->getKey());

            if ($rows()->orderByDesc('id')->value('hash') === $hash) {
                return;
            }

            $rows()->insert(['user_id' => $user->getKey(), 'hash' => $hash, 'created_at' => now()]);

            $stale = $rows()->orderByDesc('id')->offset($keep)->limit(PHP_INT_MAX)->pluck('id');

            if ($stale->isNotEmpty()) {
                $db->table(self::TABLE)->whereIn('id', $stale->all())->delete();
            }
        });
    }

    /**
     * The current hash, then the saved ones, newest first.
     *
     * @return list<string>
     */
    public function hashesFor(Authenticatable&Model $user): array
    {
        $current = (string) $user->getAuthPassword();

        $saved = $user->getConnection()->table(self::TABLE)
            ->where('user_id', $user->getKey())
            ->orderByDesc('id')
            ->pluck('hash')
            ->all();

        return [
            ...(trim($current) === '' ? [] : [$current]),
            ...array_values(array_filter($saved, is_string(...))),
        ];
    }
}
