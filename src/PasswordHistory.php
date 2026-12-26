<?php

declare(strict_types=1);

namespace CompertMe\LaravelPasswordPolicy;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use LogicException;
use PDOException;
use SensitiveParameter;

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

        if ($keep === null) {
            return;
        }

        $db = $user->getConnection();

        $db->transaction(function () use ($db, $user, $keep): void {
            // Two saves for one user run one after the other, and each reads the hash
            // stored now, not the one its model loaded before the other save.
            $fresh = $user->newQueryWithoutScopes()->whereKey($user->getKey())->lockForUpdate()->first();
            $hash = $fresh instanceof Authenticatable ? (string) $fresh->getAuthPassword() : '';

            if (trim($hash) === '') {
                return;
            }

            // Locking reads see rows other transactions committed, whatever this one read before.
            $rows = fn () => $this->rows($user)->lockForUpdate();

            // The insert comes first: a locking read before it locks a gap that users share,
            // and on MySQL their inserts then deadlock.
            $this->insert($user, $hash);

            $saved = $rows()->orderByDesc('id')->get(['id', 'hash']);
            $alreadySaved = $keep > 0 && $saved->get(1)?->hash === $hash;
            $stale = ($alreadySaved ? $saved->take(1) : $saved->skip($keep))->pluck('id');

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
        // From the write connection, as the saved rows are: a replica can still hold the
        // hash a change just replaced.
        $stored = $user->newQueryWithoutScopes()->useWritePdo()->whereKey($user->getKey())->first();
        $current = (string) ($stored instanceof Authenticatable ? $stored : $user)->getAuthPassword();

        $saved = $this->rows($user)
            ->useWritePdo()
            ->orderByDesc('id')
            ->pluck('hash')
            ->all();

        return [
            ...(trim($current) === '' ? [] : [$current]),
            ...array_values(array_filter($saved, is_string(...))),
        ];
    }

    /** Deletes the user's saved hashes. HasPasswordHistory calls it when the user is deleted for good. */
    public function forget(Model $user): void
    {
        // An app with history off, or not migrated yet, has no table, and deleting a user must still work.
        if (! $user->getConnection()->getSchemaBuilder()->hasTable(self::TABLE)) {
            return;
        }

        // The key Laravel deleted the row by: a key changed in memory and not saved isn't it.
        $this->rows($user, $user->getOriginal($user->getKeyName(), $user->getKey()))->delete();
    }

    /**
     * Inserts one row. A failure is rethrown without the hash, which Laravel puts in the message.
     * It has to happen here, inside the transaction: Laravel copies the message of a deadlock
     * into a new exception on the way out.
     */
    private function insert(Model $user, #[SensitiveParameter] string $hash): void
    {
        try {
            $user->getConnection()->table(self::TABLE)->insert([
                'user_type' => $user->getTable(),
                'user_id' => $user->getKey(),
                'hash' => $hash,
                'created_at' => now(),
            ]);
        } catch (QueryException $e) {
            /** @var PDOException $cause */
            $cause = $e->getPrevious();

            // The database can quote the row too, cut short: PostgreSQL's "Failing row contains".
            $redact = fn (string $text): string => (string) preg_replace(
                '/'.preg_quote(substr($hash, 0, 30), '/').'[^\s\'")]*/', '?', $text
            );

            // A new exception, since the trace of the original can hold the bindings. It keeps the
            // code, which tells Laravel to retry a deadlock.
            throw new QueryException($e->getConnectionName(), $e->getSql(), [], new class($redact($cause->getMessage()), $cause->getCode(), array_map(fn (mixed $part) => is_string($part) ? $redact($part) : $part, $cause->errorInfo ?? [])) extends PDOException
            {
                /** @param array<mixed> $errorInfo */
                public function __construct(string $message, int|string $code, array $errorInfo)
                {
                    parent::__construct($message);

                    $this->code = $code;
                    $this->errorInfo = $errorInfo;
                }
            });
        }
    }

    /** The user's rows: its table and key, so a subclass on the same table shares them (P005-R1). */
    private function rows(Model $user, mixed $key = null): Builder
    {
        return $user->getConnection()->table(self::TABLE)
            ->where('user_type', $user->getTable())
            ->where('user_id', $key ?? $user->getKey());
    }
}
