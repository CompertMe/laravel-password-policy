<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

it('waits for a lock held on the user and adds no row (T002-AC12)', function () {
    $user = historyUser('first-password-aa');

    config(['database.connections.second' => config('database.connections.'.DB::getDefaultConnection())]);

    $second = DB::connection('second');
    $second->beginTransaction();
    $second->table('users')->where('id', $user->getKey())->lockForUpdate()->first();

    [$timeout, $message] = DB::getDriverName() === 'pgsql'
        ? ["SET lock_timeout = '1s'", 'due to lock timeout']
        : ['SET SESSION innodb_lock_wait_timeout = 1', 'Lock wait timeout exceeded'];
    DB::statement($timeout);

    try {
        $user->rememberPassword();
        $error = null;
    } catch (QueryException $e) {
        $error = $e;
    } finally {
        $second->rollBack();
    }

    // The wait is on remember()'s own lock, not on the insert's foreign key check.
    expect($error?->getMessage())->toContain($message)
        ->and($error?->getSql())->toContain('for update');

    expect(savedHashes($user))->toBe([]);
})->skip(fn () => DB::getDriverName() === 'sqlite', 'Runs in the MySQL and PostgreSQL CI jobs');

it('lets different users change their passwords at the same moment', function () {
    // More than the first change, so the history is empty once and has rows after.
    $users = array_map(fn (int $n) => historyUser("first-password-{$n}"), range(1, 8));
    $new = Hash::make('second-password-bb');
    $results = tempnam(sys_get_temp_dir(), 'history');

    foreach (range(1, 3) as $round) {
        // Each child opens its own connection: a forked one would be shared.
        DB::disconnect();
        $start = microtime(true) + 0.3;
        $children = [];

        foreach ($users as $user) {
            $pid = pcntl_fork();

            if ($pid === 0) {
                try {
                    DB::connection()->getPdo();
                    usleep((int) max(0, ($start - microtime(true)) * 1e6));
                    DB::transaction(function () use ($user, $new, $round) {
                        $user->rememberPassword();
                        $user->forceFill(['password' => substr($new, 0, -1).$round])->save();
                    });
                } catch (Throwable $e) {
                    file_put_contents($results, $e->getMessage()."\n", FILE_APPEND | LOCK_EX);
                }

                // Not exit(): Pest's shutdown must run in the parent only.
                posix_kill(getmypid(), SIGKILL);
            }

            $children[] = $pid;
        }

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }
    }

    $errors = file_get_contents($results);
    unlink($results);

    expect($errors)->toBe('')
        ->and(array_map(fn ($user) => count(savedHashes($user)), $users))->toBe(array_fill(0, 8, 3));
})->skip(fn () => DB::getDriverName() === 'sqlite' || ! function_exists('pcntl_fork'), 'Runs in the MySQL and PostgreSQL CI jobs');
