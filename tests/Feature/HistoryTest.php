<?php

use CompertMe\LaravelPasswordPolicy\HasPasswordPolicyWords;
use CompertMe\LaravelPasswordPolicy\PasswordHistory;
use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\LaravelPasswordPolicy\Tests\Fixtures\HistoryUser;
use CompertMe\LaravelPasswordPolicy\Tests\Fixtures\SoftDeletingHistoryUser;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

it('saves the replaced hash and not the new one (T002-AC1)', function () {
    $user = historyUser('first-password-aa');
    $old = $user->getAuthPassword();

    changePassword($user, 'second-password-bb');

    expect(savedHashes($user))->toBe([$old])
        ->and(Hash::check('second-password-bb', savedHashes($user)[0]))->toBeFalse();
});

it('saves nothing when the app changes the password without remember() (T002-AC2)', function () {
    $user = historyUser('first-password-aa');

    $user->forceFill(['password' => Hash::make('second-password-bb')])->save();

    expect(savedHashes($user))->toBe([]);
});

it('saves the same current hash once (T002-AC3)', function () {
    $user = historyUser('first-password-aa');

    app(PasswordHistory::class)->remember($user);
    app(PasswordHistory::class)->remember($user);

    expect(savedHashes($user))->toBe([$user->getAuthPassword()]);
});

it('saves nothing while history is off (T002-AC4)', function () {
    config(['password-policy.history' => false]);
    $user = historyUser('first-password-aa');

    changePassword($user, 'second-password-bb');

    expect(savedHashes($user))->toBe([]);
});

it('keeps the history limit minus one rows, trimming only on save (T002-AC5)', function () {
    $user = historyUser('password-number-0');
    $replaced = [];

    foreach (range(1, 6) as $n) {
        $replaced[] = $user->getAuthPassword();
        changePassword($user, "password-number-{$n}");
    }

    expect(savedHashes($user))->toBe(array_slice($replaced, 2));

    config(['password-policy.history_limit' => 2]);
    expect(savedHashes($user))->toHaveCount(4);

    $newest = $user->getAuthPassword();
    changePassword($user, 'password-number-7');
    expect(savedHashes($user))->toBe([$newest]);
});

it('keeps no rows with a history limit of 1 (T002-AC5)', function () {
    config(['password-policy.history_limit' => 1]);
    $user = historyUser('first-password-aa');

    changePassword($user, 'second-password-bb');

    expect(savedHashes($user))->toBe([]);
});

it('removes the rows when the user is deleted for good (T002-AC6)', function () {
    $user = historyUser('first-password-aa');
    changePassword($user, 'second-password-bb');

    $user->delete();

    expect(DB::table('password_history')->count())->toBe(0);
});

it('keeps the rows on a soft delete, and a force delete removes them (T002-AC6)', function () {
    Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
    $user = historyUser('first-password-aa', SoftDeletingHistoryUser::class);
    changePassword($user, 'second-password-bb');

    $user->delete();
    expect(DB::table('password_history')->count())->toBe(1);

    $user->forceDelete();
    expect(DB::table('password_history')->count())->toBe(0);
});

it('gives the current hash, then the saved ones newest first (T002-AC7)', function () {
    $user = historyUser('password-number-0');

    foreach (range(1, 3) as $n) {
        changePassword($user, "password-number-{$n}");
    }

    $expected = [$user->getAuthPassword(), ...array_reverse(savedHashes($user))];

    expect(app(PasswordHistory::class)->hashesFor($user))->toBe($expected)->toHaveCount(4)
        ->and($user->passwordHistoryHashes())->toBe($expected);
});

it('checks forUser() against the saved hashes when none are passed (T002-AC8)', function () {
    $user = historyUser('first-password-aa-91');
    changePassword($user, 'second-password-bb-91');

    expect(messagesFor('first-password-aa-91', PasswordPolicyRule::forUser($user)))
        ->toBe([sentence('recently_used')]);
});

it('still needs hashes for a user that is not a model (T002-AC8)', function () {
    $user = new class implements HasPasswordPolicyWords
    {
        public function passwordPolicyWords(): array
        {
            return [];
        }
    };

    messagesFor('first-password-aa-91', PasswordPolicyRule::forUser($user));
})->throws(InvalidConfiguration::class, "PasswordPolicyRule needs the user's hashes while history is on.");

it('skips a null or blank current hash (T002-AC11)', function (?string $hash) {
    $user = historyUser('first-password-aa');
    changePassword($user, 'second-password-bb');
    $saved = savedHashes($user);

    $user->password = $hash;
    app(PasswordHistory::class)->remember($user);

    expect(savedHashes($user))->toBe($saved)
        ->and(app(PasswordHistory::class)->hashesFor($user))->toBe($saved);
})->with(['null' => [null], 'blank' => ['  ']]);

it('refuses a user that is not saved yet (T002-AC11)', function () {
    app(PasswordHistory::class)->remember((new HistoryUser)->forceFill(['password' => Hash::make('first-password-aa')]));
})->throws(LogicException::class, 'PasswordHistory::remember() needs a saved user');

it('rolls the insert back when the trim fails (T002-AC13)', function () {
    config(['password-policy.history_limit' => 1]);
    $user = historyUser('first-password-aa');
    DB::statement("CREATE TRIGGER refuse_trim BEFORE DELETE ON password_history BEGIN SELECT RAISE(ABORT, 'trim failed'); END");

    expect(fn () => changePassword($user, 'second-password-bb'))->toThrow(Illuminate\Database\QueryException::class, 'trim failed')
        ->and(savedHashes($user))->toBe([]);
})->skip(fn () => DB::getDriverName() !== 'sqlite', 'Uses an SQLite trigger');

it('publishes the migration, which creates the table (T002-AC14)', function () {
    $this->artisan('vendor:publish', ['--tag' => 'password-policy-migrations'])->assertSuccessful();
    $published = File::glob(database_path('migrations/*_create_password_history_table.php'));

    try {
        expect($published)->toHaveCount(1);

        Schema::drop('password_history');
        $this->artisan('migrate', ['--path' => $published[0], '--realpath' => true])->assertSuccessful();

        expect(array_column(Schema::getColumns('password_history'), 'name'))->toBe(['id', 'user_id', 'hash', 'created_at'])
            ->and(Schema::getForeignKeys('password_history'))->toHaveCount(1)
            ->and(Schema::getForeignKeys('password_history')[0])->toMatchArray([
                'columns' => ['user_id'],
                'foreign_table' => 'users',
                'foreign_columns' => ['id'],
                'on_delete' => 'cascade',
            ])
            ->and(array_column(Schema::getIndexes('password_history'), 'columns'))->toContain(['user_id', 'id']);
    } finally {
        // Leaves the database as the test found it, for the MySQL job.
        $this->artisan('migrate:rollback', ['--path' => $published[0], '--realpath' => true]);
        File::delete($published);
    }
});
