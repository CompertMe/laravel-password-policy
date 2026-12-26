<?php

use CompertMe\LaravelPasswordPolicy\Tests\Fixtures\HistoryUser;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\App;

const LIVE_URL = '/password-policy/check';
const QUICK_PASS = 'quiet-harbor-lantern-91';

/** A logged-in user whose words are ["Mona"]. */
function userCalledMona(): HistoryUser
{
    return new class extends HistoryUser
    {
        public function passwordPolicyWords(): array
        {
            return ['Mona'];
        }
    };
}

it('has no route with the published config (T003-AC1)', function () {
    $this->postJson(LIVE_URL, ['password' => 'short'])->assertNotFound();
});

it('answers a guest with codes, params and the sentence (T003-AC2)', function (string $locale) {
    enableLiveCheck();
    App::setLocale($locale);

    $this->postJson(LIVE_URL, ['password' => 'short'])
        ->assertOk()
        ->assertExactJson(['passed' => false, 'violations' => [
            ['code' => 'too_short', 'params' => ['min' => 15], 'message' => sentence('too_short', ['min' => 15], $locale)],
        ]]);
})->with(['en', 'ar']);

it('runs the quick check only: no breach check, no hashes (T003-AC3)', function () {
    enableLiveCheck();
    fakeRange(rangeAnswer(QUICK_PASS, 42));

    $this->postJson(LIVE_URL, ['password' => QUICK_PASS])
        ->assertOk()
        ->assertExactJson(['passed' => true, 'violations' => []]);
});

it('checks against the request\'s words (T003-AC4)', function () {
    enableLiveCheck();

    // The core rejects a password that is one of the words (whole-password mode).
    expect($this->postJson(LIVE_URL, ['password' => 'Mona', 'words' => ['Mona']])->json('violations.*.code'))
        ->toContain('context_word')
        ->and($this->postJson(LIVE_URL, ['password' => 'Mona'])->json('violations.*.code'))
        ->not->toContain('context_word');
});

it('adds the logged-in user\'s words to the request\'s (T003-AC5)', function (array $words, string $password) {
    enableLiveCheck();

    expect($this->actingAs(userCalledMona())->postJson(LIVE_URL, ['password' => $password, ...$words])->json('violations.*.code'))
        ->toContain('context_word');
})->with([
    'user words only' => [[], 'Mona'],
    'request word, with user words' => [['words' => ['Cairo']], 'Cairo'],
    'user word, with request words' => [['words' => ['Cairo']], 'Mona'],
]);

it('refuses a request it can\'t check (T003-AC6)', function (array $body) {
    enableLiveCheck();

    $this->postJson(LIVE_URL, $body)->assertUnprocessable();
})->with([
    'no password' => [[]],
    'password null' => [['password' => null]],
    'password not a string' => [['password' => ['a']]],
    'words not strings' => [['password' => 'short', 'words' => [1]]],
    'words not a list' => [['password' => 'short', 'words' => 'Mona']],
    'words keyed' => [['password' => 'short', 'words' => ['first' => 'Mona']]],
]);

it('takes 20 words and refuses 21, without a message per word', function () {
    enableLiveCheck();

    $this->postJson(LIVE_URL, ['password' => QUICK_PASS, 'words' => array_fill(0, 20, 'Cairo')])->assertOk();

    $errors = $this->postJson(LIVE_URL, ['password' => QUICK_PASS, 'words' => array_fill(0, 21, 1)])
        ->assertUnprocessable()->json('errors');
    expect(array_keys($errors))->toBe(['words']);
});

it('refuses an uploaded file sent as a word', function () {
    enableLiveCheck();

    // As PHP reads a multipart body: the file is not in the input.
    $this->call('POST', LIVE_URL, ['password' => QUICK_PASS], [], ['words' => [UploadedFile::fake()->create('a.txt')]], ['HTTP_ACCEPT' => 'application/json'])
        ->assertUnprocessable();
});

it('names every wrong field at once', function () {
    enableLiveCheck();

    $errors = $this->postJson(LIVE_URL, ['words' => ['Mona', 1]])->assertUnprocessable()->json('errors');
    expect(array_keys($errors))->toBe(['password', 'words.1']);
});

it('skips a value from the user model that is not text', function () {
    enableLiveCheck();
    $user = new class extends HistoryUser
    {
        public function passwordPolicyWords(): array
        {
            return [7, null, str('Mona')];
        }
    };

    expect($this->actingAs($user)->postJson(LIVE_URL, ['password' => 'Mona'])->assertOk()->json('violations.*.code'))
        ->toContain('context_word');
});

it('checks an empty password (T003-AC6)', function () {
    enableLiveCheck();

    expect($this->postJson(LIVE_URL, ['password' => ''])->assertOk()->json('violations.*.code'))->toBe(['too_short']);
});

it('checks a request with an empty word (T003-AC6)', function () {
    enableLiveCheck();

    $this->postJson(LIVE_URL, ['password' => QUICK_PASS, 'words' => ['', 'mona@example.com']])
        ->assertOk()
        ->assertJson(['passed' => true]);
});

it('lets a configuration error reach the app (T003 step 5)', function () {
    enableLiveCheck();
    config(['password-policy.min_lenght' => 20]);

    $this->withoutExceptionHandling()->postJson(LIVE_URL, ['password' => 'short']);
})->throws(InvalidConfiguration::class, 'min_lenght');

it('limits each IP to per_minute requests a minute (T003-AC7)', function () {
    enableLiveCheck(['per_minute' => 2]);
    $from = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson(LIVE_URL, ['password' => 'short']);

    $from('10.0.0.1')->assertOk();
    $from('10.0.0.1')->assertOk();
    $from('10.0.0.1')->assertTooManyRequests()->assertHeader('Retry-After');
    $from('10.0.0.2')->assertOk();
});

it('allows 30 requests a minute with the published limit (T003-AC7)', function () {
    enableLiveCheck(['per_minute' => config('password-policy.live_check.per_minute')]);

    foreach (range(1, 30) as $n) {
        $this->postJson(LIVE_URL, ['password' => 'short'])->assertOk();
    }

    $this->postJson(LIVE_URL, ['password' => 'short'])->assertTooManyRequests();
});

it('names a live_check.enabled of the wrong type at boot (T003-AC8)', function () {
    enableLiveCheck(['enabled' => 'yes']);
})->throws(InvalidConfiguration::class, 'password-policy.live_check.enabled');

it('names a wrong per_minute on the first request (T003-AC8)', function (mixed $perMinute) {
    enableLiveCheck(['per_minute' => $perMinute]);

    $this->withoutExceptionHandling()->postJson(LIVE_URL, ['password' => 'short']);
})->with(['zero' => [0], 'text' => ['many'], 'zero text' => ['0'], 'decimal text' => ['2.5']])
    ->throws(InvalidConfiguration::class, 'password-policy.live_check.per_minute');

it('takes per_minute written as a whole-number string, as env() gives it', function () {
    enableLiveCheck(['per_minute' => '1']);

    $this->postJson(LIVE_URL, ['password' => 'short'])->assertOk();
    $this->postJson(LIVE_URL, ['password' => 'short'])->assertTooManyRequests();
});
