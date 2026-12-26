<?php

use CompertMe\LaravelPasswordPolicy\Events\BreachCheckUnavailable;
use CompertMe\LaravelPasswordPolicy\PasswordPolicyRule;
use CompertMe\LaravelPasswordPolicy\PolicyFactory;
use CompertMe\PasswordPolicy\Exceptions\InvalidConfiguration;
use CompertMe\PasswordPolicy\UnavailableReason;
use Illuminate\Http\Client\StrayRequestException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

const BREACHED = 'quiet-harbor-lantern-91';

it('needs an outage choice when the breach check is on (T001-AC5)', function (?string $choice) {
    config(['password-policy.breach_check.on_unavailable' => $choice]);

    messagesFor(BREACHED, PasswordPolicyRule::for([], []));
})->with(['missing' => [null], 'unknown' => ['maybe']])
    ->throws(InvalidConfiguration::class, 'password-policy.breach_check.on_unavailable');

it('fails a breached password over Laravel\'s HTTP client (T001-AC5)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    fakeRange(rangeAnswer(BREACHED, 42));

    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([sentence('breached')]);

    Http::assertSent(fn ($request) => $request->url() === 'https://api.pwnedpasswords.com/range/'.substr(strtoupper(sha1(BREACHED)), 0, 5));
});

it('passes a password the range answer counts 0 times (T001-AC5)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    fakeRange(rangeAnswer('another-password-entirely', 42));

    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([]);
});

it('fails with breach_check_unavailable when the API answers 503 and the choice is reject (T001-AC5)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    fakeRange(Http::response('', 503));

    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([sentence('breach_check_unavailable')]);
});

it('takes the app\'s global proxy and TLS options, but not its headers or credentials', function () {
    $sent = null;
    fakeRange(function ($request, array $options) use (&$sent) {
        $sent = [$request->headers(), $options];

        return Http::response(rangeAnswer('no-password-matches-this-line', 0));
    });
    Http::globalOptions([
        'proxy' => 'http://proxy.test:3128',
        'verify' => '/etc/ssl/company-ca.pem',
        'headers' => ['X-Api-Token' => 'for-the-app-api'],
        'auth' => ['app-user', 'app-secret'],
    ]);

    messagesFor(BREACHED, PasswordPolicyRule::for([], []));

    [$headers, $options] = $sent;
    expect($options)->toMatchArray(['proxy' => 'http://proxy.test:3128', 'verify' => '/etc/ssl/company-ca.pem'])
        ->and($headers)->not->toHaveKeys(['X-Api-Token', 'Authorization']);
});

it('sends the request with the configured timeout (T001-AC6)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);

    $timeout = null;
    fakeRange(function ($request, array $options) use (&$timeout) {
        $timeout = $options['timeout'] ?? null;

        return Http::response(rangeAnswer('another-password-entirely', 1));
    });

    messagesFor(BREACHED, PasswordPolicyRule::for([], []));

    expect($timeout)->toBe(2);
});

it('uses a fake registered after the policy was built (step 4)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    app(PolicyFactory::class)->policy();

    fakeRange(rangeAnswer(BREACHED, 42));
    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([sentence('breached')]);
});

it('keeps Http::preventStrayRequests() in force (step 4)', function () {
    Http::swap(new Illuminate\Http\Client\Factory(app('events')));
    Http::preventStrayRequests();

    messagesFor(BREACHED, PasswordPolicyRule::for([], []));
})->throws(StrayRequestException::class, 'api.pwnedpasswords.com/range/');

it('fails with breach_check_unavailable when the API can\'t be reached and the choice is reject (T001-AC5)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    fakeRange(Http::failedConnection());

    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([sentence('breach_check_unavailable')]);
});

it('passes when the API answers 503 and the choice is allow (P001-R5)', function () {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => 'allow', 'timeout' => 2]]);
    fakeRange(Http::response('', 503));

    expect(messagesFor(BREACHED, PasswordPolicyRule::for([], [])))->toBe([]);
});

it('dispatches one outage event that holds only the reason, on allow and on reject (T008)', function (string $choice, Closure $answer, UnavailableReason $reason) {
    config(['password-policy.breach_check' => ['enabled' => true, 'on_unavailable' => $choice, 'timeout' => 2]]);
    fakeRange($answer());
    Event::fake([BreachCheckUnavailable::class]);

    messagesFor(BREACHED, PasswordPolicyRule::for(['Mona'], []));

    Event::assertDispatchedTimes(BreachCheckUnavailable::class, 1);
    // The whole event, private properties too: no password, hash, user word or field name.
    expect((array) Event::dispatched(BreachCheckUnavailable::class)[0][0])->toBe(['reason' => $reason]);
})->with(['allow', 'reject'])->with([
    '503' => [fn () => Http::response('', 503), UnavailableReason::HttpStatus],
    'no connection' => [fn () => Http::failedConnection(), UnavailableReason::Transport],
    'an answer that is not a range' => [fn () => Http::response('<html>'), UnavailableReason::InvalidResponse],
]);

it('dispatches no outage event when the service answers, the check is off or a quick rule refused first (T008)', function (bool $enabled, string $password, int $status, int $requests) {
    config(['password-policy.breach_check' => ['enabled' => $enabled, 'on_unavailable' => 'reject', 'timeout' => 2]]);
    // With the check off, the policy needs a blocklist file; any file will do.
    config(['password-policy.blocklists.files' => [__FILE__]]);
    fakeRange(Http::response(rangeAnswer('another-password-entirely', 1), $status));
    Event::fake([BreachCheckUnavailable::class]);

    messagesFor($password, PasswordPolicyRule::for([], []));

    Event::assertNotDispatched(BreachCheckUnavailable::class);
    Http::assertSentCount($requests);
})->with([
    'answers' => [true, BREACHED, 200, 1],
    'check off' => [false, BREACHED, 503, 0],
    'too short' => [true, 'short', 503, 0],
]);
