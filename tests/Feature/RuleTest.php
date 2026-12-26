<?php

use CompertMe\LaravelPasswordPolicy\HasPasswordPolicyWords;
use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\LaravelPasswordPolicy\PolicyFactory;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User;
use Illuminate\Hashing\HashManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

const GOOD_PASSWORD = 'quiet-harbor-lantern-91';

it('passes a good password and gives no message', function () {
    expect(messagesFor(GOOD_PASSWORD, PasswordPolicyRule::for(['Mona Hassan'], [])))->toBe([]);
});

it('gives one message per problem, all at once (T001-AC9)', function () {
    $messages = messagesFor('mona', PasswordPolicyRule::for(['Mona Hassan'], []));

    expect($messages)->toBe([
        sentence('too_short', ['min' => 15]),
        sentence('context_word'),
    ]);
});

it('leaves a word that is not a string to its own field\'s rules', function () {
    $input = ['name' => ['Mona'], 'password' => GOOD_PASSWORD];

    $errors = Validator::make($input, [
        'name' => ['required', 'string'],
        'password' => [PasswordPolicyRule::for([$input['name'], 'Cairo'], [])],
    ])->errors();

    expect($errors->keys())->toBe(['name']);
});

it('compares a word given as $request->string()', function (Closure $rule) {
    expect(messagesFor('MonaHassanAbdelrahman', $rule(str('Mona Hassan Abdelrahman'))))->toBe([sentence('context_word')]);
})->with([
    'for()' => [fn ($word) => PasswordPolicyRule::for([$word], [])],
    'forUser()' => [fn ($word) => PasswordPolicyRule::forUser(new WordsUser([$word]), [])],
]);

it('refuses a password that is itself a hash, before any slow check', function (string $hash) {
    expect(messagesFor($hash, PasswordPolicyRule::for([], [])))->toBe([sentence('*')]);

    Http::assertNothingSent();
})->with([
    'bcrypt' => [fn () => password_hash('short', PASSWORD_BCRYPT, ['cost' => 4])],
    'argon2id' => [fn () => password_hash('short', PASSWORD_ARGON2ID, ['memory_cost' => 1024, 'time_cost' => 1])],
]);

it('takes a password that only looks like a hash', function () {
    // Not a hash to PHP or to Laravel's `hashed` cast, which hashes it like any other text.
    expect(messagesFor('$2y$04$my-own-long-password', PasswordPolicyRule::for([], [])))->toBe([]);
});

it('throws when words come without hashes while history is on (T001-AC10)', function () {
    messagesFor(GOOD_PASSWORD, PasswordPolicyRule::for(['Mona']));
})->throws(InvalidConfiguration::class, "PasswordPolicyRule needs the user's hashes while history is on.");

it('throws for forUser without hashes while history is on (T001-AC10)', function () {
    messagesFor(GOOD_PASSWORD, PasswordPolicyRule::forUser(new WordsUser(['Mona'])));
})->throws(InvalidConfiguration::class, "PasswordPolicyRule needs the user's hashes while history is on.");

it('gives the missing-hashes error before a config error (T001-Q18)', function () {
    config(['password-policy.min_lenght' => 20]);

    messagesFor(GOOD_PASSWORD, PasswordPolicyRule::for(['Mona']));
})->throws(InvalidConfiguration::class, "PasswordPolicyRule needs the user's hashes while history is on.");

it('runs words without hashes while history is off (T001-AC10)', function () {
    config(['password-policy.history' => false]);

    expect(messagesFor('MonaHassanAbdelrahman', PasswordPolicyRule::for(['Mona Hassan Abdelrahman'])))
        ->toBe([sentence('context_word')]);
});

it('runs without user data when told so (T001-AC10)', function () {
    expect(messagesFor('MonaHassanAbdelrahman', PasswordPolicyRule::withoutUserData()))->toBe([]);
});

it('runs with an empty hash list (P001-R36)', function () {
    expect(messagesFor(GOOD_PASSWORD, PasswordPolicyRule::for([], [])))->toBe([]);
});

it('fails a password matching a given hash with recently_used (P001-R7)', function () {
    $hash = password_hash(GOOD_PASSWORD, PASSWORD_BCRYPT);

    expect(messagesFor(GOOD_PASSWORD, PasswordPolicyRule::for([], [$hash])))
        ->toBe([sentence('recently_used')]);
});

it('reads the words from passwordPolicyWords() (T001-AC11)', function () {
    $rule = PasswordPolicyRule::forUser(new WordsUser(['Mona Hassan']), []);

    expect(messagesFor('MonaHassan', $rule))->toContain(sentence('context_word'));
});

it('fails a value that is not a string with Laravel\'s string message, without the policy (T001-AC12)', function () {
    // With no screening the policy would throw if it ran.
    config(['password-policy.breach_check.enabled' => false, 'password-policy.blocklists.patterns' => false]);

    expect(messagesFor(['array'], PasswordPolicyRule::for([], [])))
        ->toBe([trans('validation.string', ['attribute' => 'password'])]);
});

it('leaves an empty value to the app\'s own rules (S11)', function () {
    expect(messagesFor('', PasswordPolicyRule::for([], [])))->toBe([]);
});

it('has no public constructor (T001-Q14)', function () {
    expect((new ReflectionMethod(PasswordPolicyRule::class, '__construct'))->isPrivate())->toBeTrue();
});

it('builds the policy once and reuses it (T001-Q5)', function () {
    expect(app(PolicyFactory::class))->toBe(app(PolicyFactory::class));
});

describe('login and hashing stay as they were (T001-AC1)', function () {
    beforeEach(function () {
        $this->loadLaravelMigrations();
        config(['auth.providers.users.model' => User::class]);
    });

    it('keeps the driver, the stored hash and the login result', function () {
        $user = User::forceCreate([
            'name' => 'Mona Hassan',
            'email' => 'mona@example.com',
            'password' => Hash::make(GOOD_PASSWORD),
        ]);
        $storedHash = $user->getAuthPassword();

        expect(messagesFor('a-new-calm-river-stone-7', PasswordPolicyRule::for(['Mona Hassan'], [$storedHash])))->toBe([]);

        expect(app('hash'))->toBeInstanceOf(HashManager::class)
            ->and(Hash::getDefaultDriver())->toBe('bcrypt')
            ->and($user->fresh()->getAuthPassword())->toBe($storedHash)
            ->and(Auth::attempt(['email' => 'mona@example.com', 'password' => GOOD_PASSWORD]))->toBeTrue();
    });
});

class WordsUser extends Model implements HasPasswordPolicyWords
{
    /** @param list<string> $words */
    public function __construct(private array $words = [])
    {
        parent::__construct();
    }

    public function passwordPolicyWords(): array
    {
        return $this->words;
    }
}
