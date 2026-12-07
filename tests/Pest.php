<?php

/*
|--------------------------------------------------------------------------
| Pest configuration
|--------------------------------------------------------------------------
|
| Feature tests run inside an Orchestra Testbench app with the bridge's
| provider registered. Helpers shared by several test files live here.
|
*/

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\LaravelPasswordPolicy\PasswordPolicyServiceProvider;
use CompertMe\LaravelPasswordPolicy\Tests\Fixtures\HistoryUser;
use CompertMe\LaravelPasswordPolicy\Tests\TestCase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

uses(TestCase::class)->in('Feature', 'Unit');

/**
 * The messages the rule gives for one password.
 *
 * @return list<string>
 */
function messagesFor(mixed $password, PasswordPolicyRule $rule): array
{
    return Validator::make(['password' => $password], ['password' => [$rule]])
        ->errors()
        ->get('password');
}

/** An English sentence from the bridge's own file, with params filled in. */
function sentence(string $code, array $params = [], string $locale = 'en'): string
{
    return trans("password-policy::messages.{$code}", $params, $locale);
}

/** A range answer that holds the password's suffix with this count, plus one padding line. */
function rangeAnswer(string $password, int $count): string
{
    $suffix = substr(strtoupper(sha1($password)), 5);

    return "{$suffix}:{$count}\r\n".str_repeat('0', 35).":0\r\n";
}

/**
 * Fakes the Pwned Passwords range with this answer, replacing any earlier
 * fake (Laravel uses the first fake that matches), and blocks stray requests.
 */
function fakeRange(mixed $response): void
{
    Http::swap(new Factory(app('events')));
    Http::preventStrayRequests();
    Http::fake(['api.pwnedpasswords.com/range/*' => is_string($response) ? Http::response($response) : $response]);
}

/** A saved user whose password is $password. */
function historyUser(string $password, string $class = HistoryUser::class): HistoryUser
{
    $user = new $class;
    $user->forceFill(['name' => 'Mona', 'email' => uniqid().'@example.test', 'password' => Hash::make($password)])->save();

    return $user;
}

/** Changes the password the way the README says: save the old hash, then store the new one. */
function changePassword(HistoryUser $user, string $password): void
{
    $user->rememberPassword();
    $user->forceFill(['password' => Hash::make($password)])->save();
}

/**
 * The user's saved hashes, oldest first.
 *
 * @return list<string>
 */
function savedHashes(HistoryUser $user): array
{
    return DB::table('password_history')
        ->where('user_type', $user->getTable())
        ->where('user_id', $user->getKey())
        ->orderBy('id')->pluck('hash')->all();
}

/** Turns the live check on with these settings, as if they were in the config at boot. */
function enableLiveCheck(array $settings = []): void
{
    config(['password-policy.live_check' => [...['enabled' => true, 'per_minute' => 30], ...$settings]]);

    (new PasswordPolicyServiceProvider(app()))->boot();
    app('router')->getRoutes()->refreshNameLookups();
}
