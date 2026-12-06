<?php

use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

it('passes each core key from the config to the policy (T001-AC3)', function () {
    config(['password-policy.min_length' => 20]);

    expect(messagesFor('quiet-harbor-lan', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('too_short', ['min' => 20])]);
});

it('builds the policy again when a setting changes after the first check', function () {
    expect(messagesFor('quiet-harbor-lan', PasswordPolicyRule::for([], [])))->toBe([]);

    config(['password-policy.min_length' => 20]);

    expect(messagesFor('quiet-harbor-lan', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('too_short', ['min' => 20])]);
});

it('reads the config repository the container holds now, as under Octane', function () {
    expect(messagesFor('quiet-harbor-lan', PasswordPolicyRule::for([], [])))->toBe([]);

    $copy = clone app('config');
    $copy->set('password-policy.min_length', 20);
    app()->instance('config', $copy);
    Config::clearResolvedInstance('config');

    expect(messagesFor('quiet-harbor-lan', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('too_short', ['min' => 20])]);
});

it('names an unknown key (T001-AC3)', function () {
    config(['password-policy.min_lenght' => 20]);

    messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], []));
})->throws(InvalidConfiguration::class, 'min_lenght');

it('names an unknown key inside a group of the bridge\'s settings (P001-A1)', function (string $key) {
    config(["password-policy.{$key}" => true]);

    messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], []));
})->throws(InvalidConfiguration::class)->with([
    'blocklists' => ['blocklists.fils'],
    'breach_check' => ['breach_check.enbled'],
    'live_check' => ['live_check.enabeld'],
]);

it('names the misspelled key in the error (P001-A1)', function () {
    config(['password-policy.breach_check.enbled' => false]);

    expect(fn () => messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))
        ->toThrow(InvalidConfiguration::class, 'Unknown password-policy.breach_check setting(s): enbled.');
});

it('refuses repeated passwords with the published config unchanged (T001-AC4)', function () {
    expect(messagesFor('aaaaaaaaaaaaaaaa', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('blocklisted')]);
});

it('refuses a breached password with the published config unchanged (T001-AC4)', function () {
    fakeRange(rangeAnswer('quiet-harbor-lantern-91', 42));

    expect(messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('breached')]);
});

it('passes a password when the API can\'t be reached, with the published config unchanged (T001-AC19)', function () {
    fakeRange(Http::failedConnection());

    expect(messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))->toBe([]);
});

it('reads booleans the way the core does (T001-AC20)', function (mixed $value, bool $on) {
    config(['password-policy.blocklists.patterns' => $value]);

    expect(messagesFor('aaaaaaaaaaaaaaaa', PasswordPolicyRule::for([], [])))
        ->toBe($on ? [sentence('blocklisted')] : []);
})->with([
    "'false'" => ['false', false],
    "'0'" => ['0', false],
    '0' => [0, false],
    "'true'" => ['true', true],
    '1' => [1, true],
]);

it('names a config value of the wrong type (T001-AC20)', function (string $key, mixed $value) {
    config([$key => $value]);

    expect(fn () => messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))
        ->toThrow(InvalidConfiguration::class, $key);
})->with([
    'enabled' => ['password-policy.breach_check.enabled', 'yes'],
    'patterns' => ['password-policy.blocklists.patterns', 'yes'],
    'files' => ['password-policy.blocklists.files', [123]],
    'timeout 0' => ['password-policy.breach_check.timeout', 0],
    'timeout text' => ['password-policy.breach_check.timeout', 'two'],
    'timeout under a millisecond' => ['password-policy.breach_check.timeout', '0.0001'],
    'timeout infinite' => ['password-policy.breach_check.timeout', '1e999'],
    'hash_algorithm' => ['password-policy.hash_algorithm', 1],
]);

it('keeps the breach check on when the app\'s breach_check group leaves out enabled', function () {
    config(['password-policy.breach_check' => ['on_unavailable' => 'reject', 'timeout' => 2]]);
    fakeRange(Http::response('', 503));

    expect(messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], [])))
        ->toBe([sentence('breach_check_unavailable')]);
});

it('takes a timeout written as a numeric string, as env() gives it', function () {
    config(['password-policy.breach_check.timeout' => '1.5']);
    $timeout = null;
    fakeRange(function ($request, array $options) use (&$timeout) {
        $timeout = $options['timeout'] ?? null;

        return Http::response(rangeAnswer('no-password-matches-this-line', 0));
    });

    messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], []));

    expect($timeout)->toBe(1.5);
});

it('refuses a password in a blocklist file (T001-AC4)', function () {
    $file = tempnam(sys_get_temp_dir(), 'blocklist');
    file_put_contents($file, "correcthorsebattery\n");
    config(['password-policy.blocklists.files' => [$file]]);

    try {
        expect(messagesFor('correcthorsebattery', PasswordPolicyRule::for([], [])))
            ->toBe([sentence('blocklisted')]);
    } finally {
        unlink($file);
    }
});

it('has no key that turns screening off (step 3)', function () {
    config(['password-policy.breach_check.enabled' => false, 'password-policy.blocklists.patterns' => false]);

    messagesFor('quiet-harbor-lantern-91', PasswordPolicyRule::for([], []));
})->throws(InvalidConfiguration::class);

it('publishes the config and the translations (T001-AC17)', function () {
    $config = config_path('password-policy.php');
    $lang = lang_path('vendor/password-policy');

    try {
        $this->artisan('vendor:publish', ['--tag' => 'password-policy-config'])->assertSuccessful();
        $this->artisan('vendor:publish', ['--tag' => 'password-policy-translations'])->assertSuccessful();

        expect(File::get($config))->toBe(File::get(__DIR__.'/../../config/password-policy.php'))
            ->and(File::exists("{$lang}/en/messages.php"))->toBeTrue()
            ->and(File::exists("{$lang}/ar/messages.php"))->toBeTrue();
    } finally {
        File::delete($config);
        File::deleteDirectory($lang);
    }
});

it('reads no env() values in the config (T001-Q10)', function () {
    expect(File::get(__DIR__.'/../../config/password-policy.php'))->not->toContain('env(');
});
