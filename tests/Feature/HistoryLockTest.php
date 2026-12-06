<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

it('waits for a lock held on the user and adds no row (T002-AC12)', function () {
    $user = historyUser('first-password-aa');

    config(['database.connections.second' => config('database.connections.mysql')]);

    $second = DB::connection('second');
    $second->beginTransaction();
    $second->table('users')->where('id', $user->getKey())->lockForUpdate()->first();

    DB::statement('SET SESSION innodb_lock_wait_timeout = 1');

    try {
        $user->rememberPassword();
        $error = null;
    } catch (QueryException $e) {
        $error = $e;
    } finally {
        $second->rollBack();
    }

    // The wait is on remember()'s own lock, not on the insert's foreign key check.
    expect($error?->getMessage())->toContain('Lock wait timeout exceeded')
        ->and($error?->getSql())->toContain('for update');

    expect(savedHashes($user))->toBe([]);
})->skip(fn () => DB::getDriverName() !== 'mysql', 'Runs in the MySQL CI job');
