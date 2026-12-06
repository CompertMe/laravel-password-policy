<?php

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use Composer\InstalledVersions;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

const PACKAGE_CONFIG = __DIR__.'/../../config/password-policy.php';
const SAVE_LINE = 'Call $user->rememberPassword() before you store a new password hash';
const BOOST_LINE = 'Install Laravel Boost';

beforeEach(function () {
    $this->installedVersions = InstalledVersions::getAllRawData()[0];
    config(['app.name' => 'Acme Widgets', 'app.url' => 'https://www.acme.test']);
    fakeRange(rangeAnswer('not-this-password', 1));
});

afterEach(function () {
    File::delete([config_path('password-policy.php'), ...publishedMigrations()]);
    InstalledVersions::reload($this->installedVersions);
    Password::$defaultCallback = null;
});

/** The answers Symfony lists for a keyed Prompts select: its keys, then its labels. */
function choices(array $options): array
{
    return [...array_keys($options), ...array_values($options)];
}

const HASHED_FORMS = ['typed' => "typed: yes, as typed (Laravel's default)", 'nfc' => 'nfc: no, NFC-normalized first', 'unknown' => 'unknown: not sure (checks both)'];

/** @return list<string> */
function publishedMigrations(): array
{
    return File::glob(database_path('migrations/*_create_password_history_table.php'));
}

/** The config file the command wrote, as PHP reads it. */
function writtenConfig(): array
{
    return require config_path('password-policy.php');
}

/** The package's config file with these lines replaced. */
function packageConfigWith(array $lines): string
{
    return strtr(file_get_contents(PACKAGE_CONFIG), $lines);
}

/**
 * Runs the command with real console input: each line answers the next question,
 * and an empty line takes the preselected answer.
 *
 * @return array{int, string}
 */
function install(array $lines = [], array $parameters = []): array
{
    $input = new ArrayInput(['command' => 'password-policy:install', ...$parameters]);
    $input->setStream(fopen('data://text/plain,'.rawurlencode(implode("\n", [...$lines, ...array_fill(0, 12, '')])), 'r'));
    $output = new BufferedOutput;

    return [app(Kernel::class)->handle($input, $output), $output->fetch()];
}

it('writes the preselected answers with --no-interaction (T004-AC1)', function () {
    [$code] = install(parameters: ['--no-interaction' => true]);

    expect($code)->toBe(0)
        ->and(file_get_contents(config_path('password-policy.php')))->toBe(packageConfigWith([
            "'hashed_form' => 'unknown'," => "'hashed_form' => 'typed',",
            "'context_words' => []," => "'context_words' => ['Acme Widgets', 'acme.test'],",
        ]))
        ->and(writtenConfig()['breach_check'])->toMatchArray(['enabled' => true, 'on_unavailable' => 'allow'])
        ->and(publishedMigrations())->toHaveCount(1)
        ->and(lang_path('vendor/password-policy'))->not->toBeDirectory();
});

it('preselects the same answers when the user presses Enter (T004-AC1, T004-AC6)', function () {
    [$code] = install();

    expect($code)->toBe(0)
        ->and(file_get_contents(config_path('password-policy.php')))->toBe(packageConfigWith([
            "'hashed_form' => 'unknown'," => "'hashed_form' => 'typed',",
            "'context_words' => []," => "'context_words' => ['Acme Widgets', 'acme.test'],",
        ]));

    $before = file_get_contents(config_path('password-policy.php'));
    [$code, $output] = install();

    expect($code)->toBe(1)
        ->and($output)->toContain('Nothing changed.')
        ->and(file_get_contents(config_path('password-policy.php')))->toBe($before);
});

it('finds each replaced line once in the package config (T004-Q1)', function (string $line) {
    expect(substr_count(file_get_contents(PACKAGE_CONFIG), $line))->toBe(1);
})->with([
    "'enabled' => true,", "'on_unavailable' => 'allow',", "'hash_algorithm' => null,", "'hashed_form' => 'unknown',",
    "'history' => true,", "'history_limit' => 5,", "'enabled' => false,", "'per_minute' => 30,", "'context_words' => [],",
]);

it('writes every answer, asking only choices (T004-AC2, T004-AC12)', function () {
    $this->artisan('password-policy:install')
        ->expectsConfirmation('Refuse passwords that appeared in known data breaches?', 'yes')
        ->expectsChoice('If Have I Been Pwned is down, what happens to the password?', 'reject', choices(['allow' => 'allow: accept it', 'reject' => 'reject: refuse it']))
        ->expectsChoice('Does your app hash passwords exactly as typed?', 'nfc', choices(HASHED_FORMS))
        ->expectsConfirmation('Refuse passwords the user used recently?', 'yes')
        ->expectsChoice('How many recent passwords are refused, the current one included?', '10', choices(['3' => '3', '5' => '5', '10' => '10']))
        ->expectsConfirmation('Add a route that checks the password while the user types?', 'yes')
        ->expectsChoice('How many live checks may one IP address send per minute?', '60', choices(['15' => '15', '30' => '30', '60' => '60']))
        ->expectsConfirmation("Refuse passwords built from your app's name or domain?", 'yes')
        ->assertExitCode(0)
        ->run();

    expect(writtenConfig())->toMatchArray([
        'hashed_form' => 'nfc',
        'history' => true,
        'history_limit' => 10,
        'min_length' => 15,
        'hash_algorithm' => null,
        'blocklists' => ['files' => [], 'patterns' => true],
        'live_check' => ['enabled' => true, 'per_minute' => 60],
    ])->and(writtenConfig()['breach_check'])->toMatchArray(['enabled' => true, 'on_unavailable' => 'reject']);
});

it('skips the outage question when the breach check is off (T004-AC3)', function () {
    $this->artisan('password-policy:install')
        ->expectsConfirmation('Refuse passwords that appeared in known data breaches?', 'no')
        ->expectsChoice('Does your app hash passwords exactly as typed?', 'typed', choices(HASHED_FORMS))
        ->expectsConfirmation('Refuse passwords the user used recently?', 'no')
        ->expectsConfirmation('Add a route that checks the password while the user types?', 'no')
        ->expectsConfirmation("Refuse passwords built from your app's name or domain?", 'no')
        ->run();

    expect(writtenConfig()['breach_check']['enabled'])->toBeFalse()
        ->and(writtenConfig()['breach_check']['on_unavailable'])->toBe('allow');
});

it('asks for the algorithm only with a custom driver (T004-AC4)', function () {
    config(['hashing.driver' => 'legacy']);

    $this->artisan('password-policy:install')
        ->expectsConfirmation('Refuse passwords that appeared in known data breaches?', 'yes')
        ->expectsChoice('If Have I Been Pwned is down, what happens to the password?', 'allow', choices(['allow' => 'allow: accept it', 'reject' => 'reject: refuse it']))
        ->expectsChoice("Hashing driver 'legacy' is custom. Which algorithm does it use?", 'argon2id', choices(['bcrypt' => 'bcrypt', 'argon2id' => 'argon2id', 'argon' => 'argon', 'dont-know' => "I don't know"]))
        ->expectsChoice('Does your app hash passwords exactly as typed?', 'typed', choices(HASHED_FORMS))
        ->expectsConfirmation('Refuse passwords the user used recently?', 'no')
        ->expectsConfirmation('Add a route that checks the password while the user types?', 'no')
        ->expectsConfirmation("Refuse passwords built from your app's name or domain?", 'no')
        ->run();

    expect(writtenConfig()['hash_algorithm'])->toBe('argon2id');
});

it('stops on "I don\'t know", or with a custom driver and --no-interaction (T004-AC4, T004-AC5)', function (array $lines, array $parameters) {
    config(['hashing.driver' => 'legacy']);

    [$code, $output] = install($lines, $parameters);

    expect($code)->toBe(1)
        ->and($output)->toContain('set hash_algorithm in it, then run php artisan password-policy:check')
        ->and($output)->not->toContain('password-policy:install again')
        ->and(config_path('password-policy.php'))->not->toBeFile()
        ->and(publishedMigrations())->toBe([]);
})->with([
    'preselected answer' => [[], []],
    '--no-interaction' => [[], ['--no-interaction' => true]],
]);

it('asks before overwriting a published config (T004-AC6)', function (string $answer, int $code) {
    File::put(config_path('password-policy.php'), "<?php return ['min_length' => 20] + require '".PACKAGE_CONFIG."';");
    $before = file_get_contents(config_path('password-policy.php'));

    [$exit] = install([$answer]);

    expect($exit)->toBe($code)
        ->and(file_get_contents(config_path('password-policy.php')) === $before)->toBe($code === 1);
})->with(['no' => ['no', 1], 'yes' => ['yes', 0]]);

it('stops with --no-interaction when the config is published (T004-AC6)', function () {
    File::put(config_path('password-policy.php'), '<?php return [];');

    [$code, $output] = install(parameters: ['--no-interaction' => true]);

    expect($code)->toBe(1)
        ->and($output)->toContain('Nothing changed.')
        ->and(file_get_contents(config_path('password-policy.php')))->toBe('<?php return [];');
});

it('turns history off, skips the count, the migration and the save line (T004-AC7)', function () {
    [, $output] = install(['', '', '', 'no']);

    $this->artisan('password-policy:install')
        ->expectsConfirmation('config/password-policy.php already exists. Replace it?', 'yes')
        ->expectsConfirmation('Refuse passwords that appeared in known data breaches?', 'yes')
        ->expectsChoice('If Have I Been Pwned is down, what happens to the password?', 'allow', choices(['allow' => 'allow: accept it', 'reject' => 'reject: refuse it']))
        ->expectsChoice('Does your app hash passwords exactly as typed?', 'typed', choices(HASHED_FORMS))
        ->expectsConfirmation('Refuse passwords the user used recently?', 'no')
        ->expectsConfirmation('Add a route that checks the password while the user types?', 'no')
        ->expectsConfirmation("Refuse passwords built from your app's name or domain?", 'yes')
        ->run();

    expect(writtenConfig())->toMatchArray(['history' => false, 'history_limit' => 5])
        ->and(publishedMigrations())->toBe([])
        ->and($output)->not->toContain(SAVE_LINE);
});

it('publishes no second migration (T004-AC8)', function () {
    $earlier = database_path('migrations/2020_01_01_000000_create_password_history_table.php');
    File::copy(__DIR__.'/../../database/migrations/create_password_history_table.php', $earlier);

    [, $output] = install(parameters: ['--no-interaction' => true]);

    expect($output)->toContain(SAVE_LINE)
        ->and(publishedMigrations())->toBe([$earlier]);
});

it('leaves the live check off by default (T004-AC9)', function () {
    install(parameters: ['--no-interaction' => true]);

    expect(writtenConfig()['live_check'])->toBe(['enabled' => false, 'per_minute' => 30]);
});

it('refuses the app words in the rule and the live check (T004-AC10)', function () {
    install(parameters: ['--no-interaction' => true]);

    expect(writtenConfig()['context_words'])->toBe(['Acme Widgets', 'acme.test'])
        ->and(messagesFor('Acme Widgets', PasswordPolicyRule::for([], [])))->toContain(sentence('context_word'));

    enableLiveCheck();
    expect($this->postJson('/password-policy/check', ['password' => 'Acme Widgets'])->json('violations.*.code'))
        ->toContain('context_word');
});

it('keeps context_words empty on no (T004-AC10)', function () {
    install(['', '', '', '', '', '', 'no']);

    expect(writtenConfig()['context_words'])->toBe([]);
});

it('builds the app words from the name and the URL\'s host (T004-AC10, T004-AC11)', function (array $app, ?array $words) {
    config($app);

    [, $output] = install(parameters: ['--no-interaction' => true]);

    expect(writtenConfig()['context_words'])->toBe($words ?? []);

    if ($words === null) {
        $this->artisan('password-policy:install')
            ->expectsConfirmation('config/password-policy.php already exists. Replace it?', 'yes')
            ->expectsConfirmation('Refuse passwords that appeared in known data breaches?', 'yes')
            ->expectsChoice('If Have I Been Pwned is down, what happens to the password?', 'allow', choices(['allow' => 'allow: accept it', 'reject' => 'reject: refuse it']))
            ->expectsChoice('Does your app hash passwords exactly as typed?', 'typed', choices(HASHED_FORMS))
            ->expectsConfirmation('Refuse passwords the user used recently?', 'no')
            ->expectsConfirmation('Add a route that checks the password while the user types?', 'no')
            ->run();
    }
})->with([
    'name only' => [['app.url' => null], ['Acme Widgets']],
    'host only, www. removed' => [['app.name' => ' '], ['acme.test']],
    'equal words kept once' => [['app.name' => 'acme.test'], ['acme.test']],
    'neither: not asked' => [['app.name' => '', 'app.url' => null], null],
]);

it('ends with the save line, then the check command\'s output with one composition warning (T004-AC13)', function () {
    Password::defaults(fn () => Password::min(12)->mixedCase());

    [$code, $output] = install(parameters: ['--no-interaction' => true]);

    expect($code)->toBe(0)
        ->and(substr_count($output, 'asks for composition rules'))->toBe(1)
        ->and(strpos($output, SAVE_LINE))->toBeLessThan(strpos($output, 'Every blocklist loaded.'));
});

it('exits with the check command\'s code (T004-AC14)', function () {
    [$code, $output] = install(['no']);

    expect($code)->toBe(1)
        ->and($output)->toContain('The password policy has no blocklist and no breach check')
        ->and(writtenConfig()['breach_check']['enabled'])->toBeFalse()
        ->and(publishedMigrations())->toHaveCount(1);
});

it('prints the Boost line only without Laravel Boost (T004-AC15)', function (bool $installed) {
    if ($installed) {
        InstalledVersions::reload(['root' => $this->installedVersions['root'], 'versions' => [
            'laravel/boost' => ['pretty_version' => '1.0.0', 'version' => '1.0.0.0', 'reference' => null, 'type' => 'library', 'install_path' => __DIR__, 'aliases' => [], 'dev_requirement' => true],
        ]]);
    }

    [, $output] = install(parameters: ['--no-interaction' => true]);

    expect(str_contains($output, BOOST_LINE))->toBe(! $installed);

    if (! $installed) {
        // Printed last, after the check command's output.
        expect(rtrim($output))->toEndWith("to give AI agents this package's guidelines.")
            ->and(strpos($output, BOOST_LINE))->toBeGreaterThan(strpos($output, 'Every blocklist loaded.'));
    }
})->with(['not installed' => [false], 'installed' => [true]]);
